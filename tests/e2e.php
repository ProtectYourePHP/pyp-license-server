<?php
declare(strict_types=1);

/**
 * End-to-end test of the license server:  php tests/e2e.php
 *
 * Starts the server on a temporary data directory and drives the admin UI and the license API
 * over HTTP. With PYP_MAIN=/path/to/ProtectYourePHP (or ../ProtectYourePHP next to this
 * repository) it also encodes a sample app with the real encoder and runs it against this server.
 */

require dirname(__DIR__) . '/lib/pyp-loader.php';
require dirname(__DIR__) . '/src/Totp.php';

use Pyp\Loader;

$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pyp-server-e2e-' . bin2hex(random_bytes(3));
mkdir($tmp, 0700, true);
$fails = 0;
$strict = ['-d', 'error_reporting=-1', '-d', 'display_errors=stderr'];

function check(string $name, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . ($ok || $detail === '' ? '' : "\n         " . str_replace("\n", "\n         ", $detail)) . "\n";
    $fails += $ok ? 0 : 1;
}

// ---------------------------------------------------------------- server
$port = random_int(20000, 40000);
$base = "http://127.0.0.1:$port";
$log = "$tmp/server.log";
$server = proc_open(
    array_merge([PHP_BINARY], $strict, ['-d', 'display_errors=1', '-S', "127.0.0.1:$port", '-t', "$root/public", "$root/public/index.php"]),
    [0 => ['pipe', 'r'], 1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']],
    $pipes,
    null,
    ['PYP_DATA_DIR' => "$tmp/data", 'PYP_ADMIN_EMAIL' => 'admin@example.com', 'PYP_ADMIN_PASSWORD' => 'correct horse battery', 'PYP_RATE_LIMIT' => '0', 'PYP_TRUST_PROXY' => '1'] + getenv()
);
register_shutdown_function(static function () use ($server) {
    $pid = proc_get_status($server)['pid'];
    proc_terminate($server);
    if (PHP_OS_FAMILY === 'Windows') {
        exec("taskkill /F /T /PID $pid 2>NUL");
    }
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100000);
}

$jar = [];
/** @return array{code:int, headers:array<string,string>, body:string} */
function http(string $method, string $path, $body = null, array $headers = [], bool $useJar = true): array
{
    global $base, $jar;
    $ch = curl_init($base . $path);
    $h = [];
    $cookie = $useJar ? implode('; ', array_map(static fn($k, $v) => "$k=$v", array_keys($jar), $jar)) : '';
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => array_merge($headers, $cookie !== '' ? ["Cookie: $cookie"] : []),
        CURLOPT_HEADERFUNCTION => static function ($ch, $line) use (&$h, $useJar) {
            global $jar;
            if (strpos($line, ':') !== false) {
                [$k, $v] = explode(':', $line, 2);
                $k = strtolower(trim($k));
                $h[$k] = trim($v);
                if ($useJar && $k === 'set-cookie' && preg_match('/^([^=]+)=([^;]*)/', trim($v), $m)) {
                    $jar[$m[1]] = $m[2];
                }
            }
            return strlen($line);
        },
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? http_build_query($body) : $body);
    }
    $out = (string)curl_exec($ch);
    return ['code' => (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'headers' => $h, 'body' => $out];
}

function csrf(string $html): string
{
    return preg_match('/name="_csrf" value="([0-9a-f]{64})"/', $html, $m) ? $m[1] : '';
}

echo "admin ui\n";
$r = http('GET', '/admin');
$firstCookie = $r['headers']['set-cookie'] ?? '';
check('anonymous visitors are sent to the login', $r['code'] === 303 && ($r['headers']['location'] ?? '') === '/admin/login', json_encode($r['headers']));
$r = http('GET', '/admin/login');
check('login page has security headers', isset($r['headers']['content-security-policy']) && ($r['headers']['x-frame-options'] ?? '') === 'DENY');
check('CSP allows no inline styles or scripts', strpos($r['headers']['content-security-policy'] ?? '', 'unsafe-inline') === false
    && !preg_match('/<style|<script>|style="|onclick=/i', $r['body']), $r['headers']['content-security-policy'] ?? '');
check('admin cookie is SameSite=Strict and HttpOnly', (bool)preg_match('/samesite=strict/i', $firstCookie)
    && stripos($firstCookie, 'httponly') !== false, $firstCookie);
$a = http('GET', '/assets/app.css', null, [], false);
check('stylesheet is served from /assets', $a['code'] === 200 && strpos($a['body'], '{') !== false);
$token = csrf($r['body']);
$r = http('POST', '/admin/login', ['_csrf' => $token, 'email' => 'admin@example.com', 'password' => 'wrong password!!'],
    ['X-Forwarded-For: 6.6.6.6, 203.0.113.7']);
check('wrong password refused', $r['code'] === 401);
$r = http('POST', '/admin/login', ['_csrf' => $token, 'email' => 'admin@example.com', 'password' => 'correct horse battery'], ['Origin: https://evil.example']);
check('POST from a foreign origin refused', $r['code'] === 419);
$r = http('POST', '/admin/login', ['email' => 'admin@example.com', 'password' => 'correct horse battery']);
check('POST without csrf token refused', $r['code'] === 419);
$r = http('POST', '/admin/login', ['_csrf' => $token, 'email' => 'admin@example.com', 'password' => 'correct horse battery']);
check('admin from PYP_ADMIN_* can sign in', $r['code'] === 303 && ($r['headers']['location'] ?? '') === '/admin', $r['code'] . $r['body']);
$r = http('GET', '/admin/setup');
check('setup is closed once an admin exists', $r['code'] === 303);

$r = http('GET', '/admin/projects');
$token = csrf($r['body']);
check('csrf token rotated on login', $token !== '' && strlen($token) === 64);
$r = http('POST', '/admin/projects', ['_csrf' => $token, 'name' => 'Demo Shop']);
preg_match('#/admin/projects/(prj_[0-9a-f]{12})$#', $r['headers']['location'] ?? '', $m);
$projectId = $m[1] ?? '';
check('project created', $projectId !== '', json_encode($r['headers']));

$r = http('POST', "/admin/projects/$projectId/download", ['_csrf' => $token]);
$project = json_decode($r['body'], true);
check('project file downloads (encoder format)', is_array($project) && ($project['project'] ?? '') === $projectId && strlen((string)base64_decode($project['secret'] ?? '')) === 32, substr($r['body'], 0, 200));
file_put_contents("$tmp/pyp.project.json", $r['body']);
$db = (string)file_get_contents("$tmp/data/pyp.sqlite");
check('project secrets are encrypted at rest', $project && strpos($db, $project['secret']) === false && strpos($db, $project['sign_secret']) === false);

function createLicense(array $fields): array
{
    global $token, $projectId;
    $r = http('POST', '/admin/licenses', ['_csrf' => $token, 'project' => $projectId] + $fields);
    if (!preg_match('#/admin/licenses/(lic_[0-9a-f]{12})$#', $r['headers']['location'] ?? '', $m)) {
        return ['', '', $r];
    }
    $page = http('GET', '/admin/licenses/' . $m[1]);
    preg_match('/class="keybox"><code>([A-Z0-9-]+)</', $page['body'], $k);
    return [$m[1], $k[1] ?? '', $page];
}

[$licId, $key, $page] = createLicense(['customer' => '<script>alert(1)</script> GmbH', 'domains' => "*.example.com\nshop.test", 'ips' => '10.0.0.0/8', 'expires' => gmdate('Y-m-d', time() + 86400 * 30), 'ttl' => '0']);
check('license created with key', (bool)preg_match('/^PYP(-[0-9A-Z]{5}){5}$/', $key), substr($page['body'] ?? '', 0, 300));
check('customer names are escaped (no XSS)', strpos($page['body'], '<script>alert(1)') === false && strpos($page['body'], '&lt;script&gt;') !== false);
$r = http('POST', '/admin/licenses', ['_csrf' => $token, 'project' => $projectId, 'ips' => '999.1.1.1']);
check('invalid input rejected with message', $r['code'] === 422 && strpos($r['body'], 'Invalid IP') !== false);
$r = http('GET', '/admin/licenses?q=GmbH&status=active');
check('license search finds the license', strpos($r['body'], $licId) !== false);
$r = http('GET', '/admin/licenses?q=' . rawurlencode($key));
check('license search finds a full key', strpos($r['body'], $licId) !== false);
$db = (string)file_get_contents("$tmp/data/pyp.sqlite") . (string)@file_get_contents("$tmp/data/pyp.sqlite-wal");
check('license keys are encrypted at rest', $key !== '' && strpos($db, $key) === false && strpos($db, substr($key, 4)) === false);

echo "license api\n";
$r = http('GET', '/api/v1/license', null, [], false);
check('GET -> 405', $r['code'] === 405);
$r = http('POST', '/api/v1/license', '{nope', ['Content-Type: application/json'], false);
check('invalid JSON -> 400', $r['code'] === 400);
$r = http('GET', '/api/v1/health', null, [], false);
check('health endpoint', $r['code'] === 200 && (json_decode($r['body'], true)['ok'] ?? false) === true);

function grant(string $license, array $host): array
{
    global $projectId;
    $kp = sodium_crypto_box_keypair();
    $nonce = base64_encode(random_bytes(16));
    $req = ['v' => 1, 'project' => $projectId, 'license' => $license, 'nonce' => $nonce,
        'epk' => base64_encode(sodium_crypto_box_publickey($kp)), 'host' => $host, 'php' => PHP_VERSION, 'loader' => Loader::VERSION];
    $r = http('POST', '/api/v1/license', json_encode($req), ['Content-Type: application/json'], false);
    return [json_decode($r['body'], true) ?: [], $kp, $nonce];
}

function signed(array $resp, string $pk): bool
{
    $sig = base64_decode((string)($resp['signature'] ?? ''), true);
    unset($resp['signature']);
    return $sig !== false && strlen($sig) === 64 && sodium_crypto_sign_verify_detached($sig, Loader::canonical($resp), base64_decode($pk));
}

$host = ['domain' => 'shop.example.com', 'hostname' => 'web1', 'ips' => ['10.1.2.3'], 'macs' => []];
[$resp, $kp, $nonce] = grant($key, $host);
$share = isset($resp['key']) ? sodium_crypto_box_seal_open(base64_decode($resp['key']), $kp) : false;
check('valid license -> ok, signed, nonce echoed', ($resp['status'] ?? '') === 'ok' && signed($resp, $project['sign_public']) && $resp['nonce'] === $nonce, json_encode($resp));
check('key share matches the project secret', $share === Loader::projectShare(base64_decode($project['secret'])));
[$resp] = grant($key, ['domain' => 'evil.org'] + $host);
check('wrong domain -> not_authorized (signed, no key)', ($resp['status'] ?? '') === 'not_authorized' && $resp['key'] === null && signed($resp, $project['sign_public']), json_encode($resp));
[$resp] = grant('PYP-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE', $host);
check('unknown key -> invalid', ($resp['status'] ?? '') === 'invalid');

http('POST', "/admin/licenses/$licId/revoke", ['_csrf' => $token]);
[$resp] = grant($key, $host);
check('revoked in the UI -> revoked over the API', ($resp['status'] ?? '') === 'revoked', json_encode($resp));
http('POST', "/admin/licenses/$licId/restore", ['_csrf' => $token]);
[$resp] = grant($key, $host);
check('restored -> ok again', ($resp['status'] ?? '') === 'ok');

$r = http('GET', '/admin/checks');
check('activity log lists the checks', substr_count($r['body'], 'Label--green">Ok</span>') >= 2
    && strpos($r['body'], 'Revoked</span>') !== false, substr($r['body'], 0, 0));

echo "activation lock, paths, periods, type\n";
$hostA = ['domain' => 'a.example.com', 'hostname' => 'web1', 'ips' => ['10.1.1.1'], 'macs' => ['aa:bb:cc:dd:ee:01'], 'path' => '/var/www/a/httpdocs'];
[$lockId, $lockKey] = createLicense(['customer' => 'Lock GmbH', 'type' => 'premium', 'lock' => ['domain', 'ip', 'mac', 'path'],
    'support_until' => '2027-03-31', 'updates_until' => '2027-06-30', 'ttl' => '0']);
$r = http('GET', "/admin/licenses/$lockId");
check('new license shows "not activated yet"', strpos($r['body'], 'Not activated yet') !== false);
[$resp] = grant($lockKey, $hostA);
check('first activation succeeds and locks the installation', ($resp['status'] ?? '') === 'ok'
    && ($resp['license']['domains'] ?? null) === ['a.example.com'] && ($resp['license']['paths'] ?? null) === ['/var/www/a/httpdocs']
    && ($resp['license']['ips'] ?? null) === ['10.1.1.1'] && ($resp['license']['macs'] ?? null) === ['aa:bb:cc:dd:ee:01'], json_encode($resp));
check('license sends type, support and update period', ($resp['license']['type'] ?? '') === 'premium'
    && ($resp['license']['support_until'] ?? '') === '2027-03-31T23:59:59Z' && ($resp['license']['updates_until'] ?? '') === '2027-06-30T23:59:59Z');
check('locked response is signed', signed($resp, $project['sign_public']));
[$resp] = grant($lockKey, $hostA);
check('same installation keeps working', ($resp['status'] ?? '') === 'ok');
[$resp] = grant($lockKey, ['domain' => 'b.example.com'] + $hostA);
check('other domain refused with a clear message', ($resp['status'] ?? '') === 'not_authorized' && strpos((string)$resp['message'], 'already activated') !== false, json_encode($resp));
[$resp] = grant($lockKey, ['path' => '/var/www/copy/httpdocs'] + $hostA);
check('copy in another path refused', ($resp['status'] ?? '') === 'not_authorized');
[$resp] = grant($lockKey, ['ips' => ['10.9.9.9']] + $hostA);
check('other server IP refused', ($resp['status'] ?? '') === 'not_authorized');
[$resp] = grant($lockKey, ['macs' => ['aa:bb:cc:dd:ee:99']] + $hostA);
check('other MAC refused', ($resp['status'] ?? '') === 'not_authorized');
$r = http('GET', "/admin/licenses/$lockId");
check('admin shows the locked installation', strpos($r['body'], 'a.example.com') !== false && strpos($r['body'], '/var/www/a/httpdocs') !== false
    && strpos($r['body'], 'Reset activation') !== false);
http('POST', "/admin/licenses/$lockId/reset-activation", ['_csrf' => $token]);
$hostB = ['domain' => 'b.example.com', 'hostname' => 'web2', 'ips' => ['10.2.2.2'], 'macs' => [], 'path' => '/srv/b'];
[$resp] = grant($lockKey, $hostB);
check('after reset the next installation activates (no MAC reported -> MAC not locked)', ($resp['status'] ?? '') === 'ok'
    && ($resp['license']['domains'] ?? null) === ['b.example.com'] && ($resp['license']['macs'] ?? null) === [], json_encode($resp));
[$resp] = grant($lockKey, $hostA);
check('previous installation is refused after the move', ($resp['status'] ?? '') === 'not_authorized');

// unchecking a lock field stops enforcing it
$edit = http('GET', "/admin/licenses/$lockId");
http('POST', "/admin/licenses/$lockId", ['_csrf' => $token, 'customer' => 'Lock GmbH', 'type' => 'premium', 'lock' => ['domain'], 'ttl' => '0']);
[$resp] = grant($lockKey, ['path' => '/srv/elsewhere', 'ips' => ['10.3.3.3']] + $hostB);
check('only still-selected lock fields are enforced', ($resp['status'] ?? '') === 'ok', json_encode($resp));

// a CLI check (cron, installer) reports the hostname as domain: it must not become the locked domain
[$cliId, $cliKey] = createLicense(['customer' => 'Cron AG', 'lock' => ['domain', 'path'], 'ttl' => '0', 'cli' => '1']);
$hostWeb = ['domain' => 'shop.example.com', 'hostname' => 'web9', 'ips' => ['10.4.4.4'], 'macs' => [], 'path' => '/var/www/shop', 'sapi' => 'web'];
[$resp] = grant($cliKey, ['domain' => 'web9', 'sapi' => 'cli'] + $hostWeb);
check('CLI check before the first web request is allowed and does not lock', ($resp['status'] ?? '') === 'ok'
    && ($resp['license']['domains'] ?? null) === [], json_encode($resp));
[$resp] = grant($cliKey, $hostWeb);
check('first web request locks to the real domain', ($resp['status'] ?? '') === 'ok'
    && ($resp['license']['domains'] ?? null) === ['shop.example.com'], json_encode($resp));

[$resp] = grant($cliKey, ['domain' => '', 'sapi' => 'cli'] + $hostWeb);
check('CLI without a domain passes the domain lock (cron, artisan)', ($resp['status'] ?? '') === 'ok', json_encode($resp));
check('license tells the loader that CLI runs without a domain are allowed', ($resp['license']['cli'] ?? null) === true);
[$strictId, $strictKey] = createLicense(['customer' => 'Strict AG', 'lock' => ['domain'], 'domains' => 'shop.example.com', 'ttl' => '0']);
[$resp] = grant($strictKey, ['domain' => '', 'sapi' => 'cli'] + $hostWeb);
check('new licenses: CLI without a domain cannot bypass the domain restriction', ($resp['status'] ?? '') === 'not_authorized'
    && ($resp['license']['cli'] ?? null) === false, json_encode($resp));
[$resp] = grant($strictKey, $hostWeb);
[$resp] = grant($strictKey, ['domain' => '', 'sapi' => 'cli'] + $hostWeb);
check('new licenses: CLI without a domain cannot bypass the domain lock', ($resp['status'] ?? '') === 'not_authorized', json_encode($resp));
[$resp] = grant($strictKey, ['domain' => 'shop.example.com', 'sapi' => 'cli'] + $hostWeb);
check('CLI with PYP_DOMAIN passes', ($resp['status'] ?? '') === 'ok', json_encode($resp));

[$pathId, $pathKey] = createLicense(['customer' => 'Path AG', 'paths' => "/srv/apps/*\n/var/www/shop"]);
[$resp] = grant($pathKey, ['path' => '/srv/apps/one'] + $hostB);
check('path restriction: /srv/apps/* allows /srv/apps/one', ($resp['status'] ?? '') === 'ok', json_encode($resp));
[$resp] = grant($pathKey, ['path' => '/srv/other'] + $hostB);
check('path restriction refuses other paths', ($resp['status'] ?? '') === 'not_authorized');
[$resp] = grant($pathKey, array_diff_key($hostB, ['path' => 1]));
check('path restriction refuses loaders that report no path', ($resp['status'] ?? '') === 'not_authorized');
$r = http('POST', '/admin/licenses', ['_csrf' => $token, 'project' => $projectId, 'paths' => 'relative/path']);
check('relative paths are rejected', $r['code'] === 422 && strpos($r['body'], 'Invalid path') !== false);

$r = http('GET', '/admin/licenses?type=premium');
check('licenses can be filtered by type', strpos($r['body'], 'Lock GmbH') !== false && strpos($r['body'], 'Path AG') === false);
foreach (['/admin', '/admin/licenses', '/admin/licenses/new', "/admin/licenses/$lockId", '/admin/projects', "/admin/projects/$projectId", '/admin/checks', '/admin/audit', '/admin/account', '/admin/account/security'] as $page) {
    $r = http('GET', $page);
    if ($r['code'] !== 200 || strpos($r['body'], 'class="AppHeader"') === false || preg_match('/<style|style="|<script>/', $r['body'])) {
        check("page $page renders with the app header (no inline styles)", false, $r['code'] . ' ' . substr(strip_tags($r['body']), 0, 300));
    }
}
check('all admin pages render with the app header, no inline styles', true);

echo "security\n";
$r = http('GET', '/admin/audit');
check('audit log records failed sign-ins with the proxy-reported client IP (not the forged one)',
    strpos($r['body'], 'login.failed') !== false && strpos($r['body'], '203.0.113.7') !== false && strpos($r['body'], '6.6.6.6') === false);
check('audit log records license and project actions', strpos($r['body'], 'license.revoke') !== false && strpos($r['body'], 'project.download') !== false);
$r = http('POST', '/admin/confirm', ['_csrf' => $token, 'password' => 'wrong', 'next' => '/admin']);
check('sudo confirmation refuses a wrong password', $r['code'] === 401);
$r = http('POST', '/admin/confirm', ['_csrf' => $token, 'password' => 'correct horse battery', 'next' => '//evil.example/x']);
check('sudo confirmation does not redirect off-site', $r['code'] === 303 && ($r['headers']['location'] ?? '') === '/admin', json_encode($r['headers']));

// two-factor authentication
http('POST', '/admin/account/2fa/start', ['_csrf' => $token]);
$r = http('GET', '/admin/account/security');
preg_match('/data-copy="([A-Z2-7]{32})"/', $r['body'], $m);
$secret = $m[1] ?? '';
check('2FA setup shows a secret and an otpauth link', $secret !== '' && strpos($r['body'], 'otpauth://totp/') !== false);
$r = http('POST', '/admin/account/2fa/enable', ['_csrf' => $token, 'code' => '000000']);
check('2FA is not enabled with a wrong code', $r['code'] === 422);
$code = $secret !== '' ? \PypServer\Totp::code($secret, intdiv(time(), 30)) : '';
$r = http('POST', '/admin/account/2fa/enable', ['_csrf' => $token, 'code' => $code]);
$r = http('GET', '/admin/account/security');
preg_match_all('/<span>([a-z2-7]{4}-[a-z2-7]{4}-[a-z2-7]{2})<\/span>/', $r['body'], $m);
$recovery = $m[1] ?? [];
check('2FA enabled, ten recovery codes shown once', count($recovery) === 10, substr(strip_tags($r['body']), 0, 400));
$r = http('GET', '/admin/account/security');
check('recovery codes are not shown again', strpos($r['body'], $recovery[0] ?? 'none') === false);
http('POST', '/admin/logout', ['_csrf' => $token]);
$r = http('GET', '/admin/login');
$token = csrf($r['body']);
$r = http('POST', '/admin/login', ['_csrf' => $token, 'email' => 'admin@example.com', 'password' => 'correct horse battery']);
check('password alone leads to the second factor', $r['code'] === 303 && ($r['headers']['location'] ?? '') === '/admin/login/2fa');
$r = http('GET', '/admin');
check('no admin access before the second factor', $r['code'] === 303 && ($r['headers']['location'] ?? '') === '/admin/login/2fa');
$r = http('GET', '/admin/login/2fa');
$token = csrf($r['body']);
$r = http('POST', '/admin/login/2fa', ['_csrf' => $token, 'code' => $code]);
check('a used authenticator code cannot be replayed', $r['code'] === 401);
$r = http('POST', '/admin/login/2fa', ['_csrf' => $token, 'code' => strtoupper($recovery[0] ?? '')]);
check('recovery code signs in', $r['code'] === 303 && ($r['headers']['location'] ?? '') === '/admin', $r['code'] . ' ' . substr(strip_tags($r['body']), 0, 200));
$saved = $jar;
http('POST', '/admin/logout', ['_csrf' => csrf(http('GET', '/admin/account')['body'])]);
$r = http('GET', '/admin/login');
$token = csrf($r['body']);
http('POST', '/admin/login', ['_csrf' => $token, 'email' => 'admin@example.com', 'password' => 'correct horse battery']);
$token = csrf(http('GET', '/admin/login/2fa')['body']);
$r = http('POST', '/admin/login/2fa', ['_csrf' => $token, 'code' => $recovery[0] ?? '']);
check('a recovery code works only once', $r['code'] === 401);
$r = http('POST', '/admin/login/2fa', ['_csrf' => $token, 'code' => $recovery[1] ?? '']);
check('second recovery code signs in', $r['code'] === 303);
$second = $jar;

// changing the password ends the other sessions
$jar = $second;
$token = csrf(http('GET', '/admin/account')['body']);
$r = http('POST', '/admin/account', ['_csrf' => $token, 'current' => 'correct horse battery', 'password' => 'a new long passphrase', 'password2' => 'a new long passphrase']);
check('password changed', $r['code'] === 303);
$r = http('GET', '/admin');
check('the session that changed the password stays signed in', $r['code'] === 200);
$second = $jar;   // the session id was renewed
$jar = $saved;
$r = http('GET', '/admin');
check('other sessions are signed out after a password change', $r['code'] === 303 && ($r['headers']['location'] ?? '') === '/admin/login');
$jar = $second;
$token = csrf(http('GET', '/admin/account')['body']);

echo "server settings\n";
$r = http('GET', '/admin');
check('dashboard offers one-click fixes for the base URL and the app key',
    strpos($r['body'], 'action="/admin/settings/server/base-url"') !== false && strpos($r['body'], 'href="/admin/settings/server#app-key"') !== false);
$token = csrf($r['body']);
$r = http('POST', '/admin/settings/server/base-url', ['_csrf' => $token, 'base_url' => 'javascript:alert(1)']);
check('invalid base URL is rejected', $r['code'] === 422);
$r = http('POST', '/admin/settings/server/base-url', ['_csrf' => $token, 'base_url' => $base . '/', 'next' => '/admin']);
check('base URL applied from the dashboard', $r['code'] === 303 && ($r['headers']['location'] ?? '') === '/admin');
$r = http('GET', '/admin');
check('checklist shows the base URL as configured', strpos($r['body'], 'action="/admin/settings/server/base-url"') === false);
$r = http('GET', '/admin/settings/server');
check('server settings page renders', $r['code'] === 200 && strpos($r['body'], 'value="' . $base . '"') !== false && strpos($r['body'], 'Reveal app key') !== false);
$r = http('POST', '/admin/settings/server/reveal-key', ['_csrf' => $token]);
$r = http('GET', '/admin/settings/server');
$appKey = trim((string)file_get_contents("$tmp/data/app.key"));
check('app key is revealed once for PYP_APP_KEY', strpos($r['body'], 'PYP_APP_KEY=' . $appKey) !== false);
$r = http('GET', '/admin/settings/server');
check('revealed app key is not shown again', strpos($r['body'], $appKey) === false);
$r = http('POST', '/admin/settings/server/delete-key-file', ['_csrf' => $token]);
check('key file is not removed while PYP_APP_KEY is not set', is_file("$tmp/data/app.key"));
$r = http('GET', '/admin/audit');
check('settings changes are audited', strpos($r['body'], 'settings.base_url') !== false && strpos($r['body'], 'settings.app_key_revealed') !== false);

echo "migration\n";
$mig = "$tmp/migrate.php";
file_put_contents($mig, '<?php
require ' . var_export("$root/src/bootstrap.php", true) . ';
use PypServer\Db; use PypServer\Store; use PypServer\Config;
$pdo = new PDO("sqlite:" . Config::dbPath());
foreach ([1, 2] as $v) { foreach ((new ReflectionClassConstant(Db::class, "MIGRATIONS"))->getValue()[$v] as $sql) { $pdo->exec($sql); } }
$pdo->exec("PRAGMA user_version = 2");
$pdo->exec("INSERT INTO projects VALUES (\'prj_old\', \'Old\', \'x\', \'x\', \'x\', \'2024-01-01T00:00:00Z\')");
$pdo->exec("INSERT INTO licenses (id, license_key, project_id, created_at, updated_at) VALUES (\'lic_000000000001\', \'PYP-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE\', \'prj_old\', \'2024-01-01\', \'2024-01-01\')");
$pdo = null;
$store = new Store(Db::pdo());
$l = $store->licenseByKey("pyp-aaaaa-bbbbb-ccccc-ddddd-eeeee");
echo json_encode([$l["id"] ?? null, $store->license("lic_000000000001")["license_key"] ?? null]);
');
putenv("PYP_DATA_DIR=$tmp/migdata");
$out = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($mig) . ' 2>&1');
putenv('PYP_DATA_DIR');
$res = json_decode((string)$out, true);
$res[] = strpos((string)@file_get_contents("$tmp/migdata/pyp.sqlite") . (string)@file_get_contents("$tmp/migdata/pyp.sqlite-wal"), 'BBBBB-CCCCC') === false;
check('existing plaintext license keys are migrated (encrypted, still found)', $res === ['lic_000000000001', 'PYP-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE', true], (string)$out);

// ---------------------------------------------------------------- real encoder interop
$main = getenv('PYP_MAIN') ?: dirname($root) . '/ProtectYourePHP';
if (is_file("$main/bin/pyp")) {
    echo "interop with the PYP encoder + loader ($main)\n";
    mkdir("$tmp/app");
    file_put_contents("$tmp/app/index.php", "<?php\nfunction secret_sum(array \$n): int { \$t = 0; foreach (\$n as \$x) { \$t += \$x; } return \$t; }\necho 'sum=', secret_sum([2, 3, 4]), \"\\n\";\n");
    $run = static function (array $cmd, array $env = []) use ($strict): array {
        $p = proc_open(array_merge([PHP_BINARY], $strict, $cmd), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pp, null, $env + getenv());
        $o = trim((string)stream_get_contents($pp[1]));
        $e = trim((string)stream_get_contents($pp[2]));
        return [$o, $e, proc_close($p)];
    };
    [$o, $e, $c] = $run(["$main/bin/pyp", 'encode', "--project-file=$tmp/pyp.project.json", "--src=$tmp/app", "--out=$tmp/dist", "--server=$base/api/v1/license"]);
    check('encode against this server', $c === 0, "$o\n$e");
    $env = ['PYP_LICENSE' => $key, 'PYP_DOMAIN' => 'shop.example.com', 'PYP_IP' => '10.1.2.3', 'PYP_CACHE_DIR' => "$tmp/cache"];
    [$o, $e, $c] = $run(["$tmp/dist/index.php"], $env);
    check('encoded app runs with a license from this server', $c === 0 && $o === 'sum=9' && $e === '', "$o\n$e");
    http('POST', "/admin/licenses/$licId/revoke", ['_csrf' => $token]);
    [$o, $e, $c] = $run(["$tmp/dist/index.php"], $env);
    check('revoking in the UI stops the encoded app (ttl 0)', $c !== 0 && strpos($e, 'not licensed') !== false, "$o\n$e");
} else {
    echo "interop skipped (set PYP_MAIN to the ProtectYourePHP repository)\n";
}

$logText = (string)file_get_contents($log);
check('no warnings/deprecations in the server log', !preg_match('/(Deprecated|Warning|Notice|Fatal error)/', $logText),
    implode("\n", preg_grep('/(Deprecated|Warning|Notice|Fatal)/', explode("\n", $logText))));

echo "\nPHP " . PHP_VERSION . ': ' . ($fails === 0 ? "ALL PASSED\n" : "$fails FAILED\n");
exit($fails === 0 ? 0 : 1);
