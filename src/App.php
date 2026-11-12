<?php
declare(strict_types=1);

namespace PypServer;

/** Front controller: routing and the admin UI controllers. */
final class App
{
    private Store $store;

    public function __construct()
    {
        $this->store = new Store(Db::pdo());
    }

    public function run(): void
    {
        $method = Http::method();
        $path = Http::path();

        try {
            // ---- public API (no session)
            if ($path === '/api/v1/license') {
                $this->api($method);
                return;
            }
            if ($path === '/api/v1/health') {
                Http::json(['ok' => true, 'service' => 'pyp-license-server', 'protocol' => 1]);
                return;
            }
            if ($path === '/') {
                Http::redirect('/admin', 302);
                return;
            }
            if ($path !== '/admin' && strncmp($path, '/admin/', 7) !== 0) {
                View::render('error', ['title' => 'Not found', 'message' => 'This page does not exist.'], 404);
                return;
            }

            // ---- admin UI
            Http::startSession();
            $this->bootstrapAdminFromEnv();
            if ($method === 'POST' && !Http::checkCsrf()) {
                View::render('error', ['title' => 'Session expired', 'message' => 'Please go back, reload the page and try again.'], 419);
                return;
            }
            if ($this->store->userCount() === 0) {
                $this->setup($method);
                return;
            }
            if ($path === '/admin/setup') {
                Http::redirect('/admin/login');
                return;
            }
            if ($path === '/admin/login') {
                $this->login($method);
                return;
            }
            $user = Http::userId() !== null ? $this->store->user(Http::userId()) : null;
            if (!$user) {
                Http::logout();
                Http::redirect('/admin/login');
                return;
            }
            $this->admin($method, $path, $user);
        } catch (\Throwable $e) {
            error_log('pyp-license-server: ' . $e);
            if (str_starts_with($path, '/api/')) {
                Http::json(['status' => 'invalid', 'message' => 'Internal error.'], 500);
            } else {
                View::render('error', ['title' => 'Error', 'message' => 'Something went wrong. Details are in the server error log.'], 500);
            }
        }
    }

    // ================================================================ API

    private function api(string $method): void
    {
        if ($method !== 'POST') {
            header('Allow: POST');
            Http::json(['status' => 'invalid', 'message' => 'POST a JSON request.'], 405);
            return;
        }
        $ip = Http::clientIp();
        $limit = Config::rateLimit();
        if ($limit > 0 && $this->store->hit('api:' . $ip, 60) > $limit) {
            header('Retry-After: 60');
            Http::json(['status' => 'invalid', 'message' => 'Too many requests.'], 429);
            return;
        }
        $body = (string)file_get_contents('php://input', false, null, 0, 16385);
        $req = strlen($body) <= 16384 ? json_decode($body, true, 8) : null;
        if (!is_array($req)) {
            Http::json(['status' => 'invalid', 'message' => 'Invalid JSON request.'], 400);
            return;
        }
        Http::json((new Api($this->store))->handle($req, $ip));
    }

    // ================================================================ setup / login

    private function bootstrapAdminFromEnv(): void
    {
        $email = getenv('PYP_ADMIN_EMAIL');
        $password = getenv('PYP_ADMIN_PASSWORD');
        if ($email && $password && $this->store->userCount() === 0) {
            $this->store->createUser($email, $password);
            Config::clearSetupToken();
        }
    }

    private function setup(string $method): void
    {
        $error = null;
        $token = Config::setupToken();
        if ($method === 'POST') {
            if (!hash_equals($token, trim((string)($_POST['token'] ?? '')))) {
                $error = 'The setup token is wrong. You find it in the file data/setup-token.txt on the server.';
            } elseif ((string)($_POST['password'] ?? '') !== (string)($_POST['password2'] ?? '')) {
                $error = 'The passwords do not match.';
            } else {
                try {
                    $id = $this->store->createUser(trim((string)($_POST['email'] ?? '')), (string)($_POST['password'] ?? ''));
                    Config::clearSetupToken();
                    Http::login($id);
                    Http::flash('Welcome! Create your first project to get started.');
                    Http::redirect('/admin/projects');
                    return;
                } catch (\InvalidArgumentException $e) {
                    $error = $e->getMessage();
                }
            }
        }
        View::render('setup', ['title' => 'Set up', 'error' => $error, 'email' => (string)($_POST['email'] ?? ''), 'tokenFile' => Config::dataDir() . '/setup-token.txt'], $error ? 422 : 200);
    }

    private function login(string $method): void
    {
        if (Http::userId() !== null && $method === 'GET') {
            Http::redirect('/admin');
            return;
        }
        $error = null;
        $email = trim((string)($_POST['email'] ?? ''));
        if ($method === 'POST') {
            $ip = Http::clientIp();
            if ($this->store->hit('login:' . $ip, 900) > 10) {
                $error = 'Too many login attempts. Please wait 15 minutes.';
            } else {
                $user = $this->store->userByEmail($email);
                $password = (string)($_POST['password'] ?? '');
                // unknown users cost the same time as known ones (no user enumeration via timing)
                $hash = $user['password_hash'] ?? password_hash(random_bytes(16), PASSWORD_DEFAULT);
                if (password_verify($password, $hash) && $user) {
                    Http::login((int)$user['id']);
                    $this->store->touchLogin((int)$user['id'], $password, $hash);
                    Http::redirect('/admin');
                    return;
                }
                $error = 'E-mail or password is wrong.';
            }
        }
        View::render('login', ['title' => 'Sign in', 'error' => $error, 'email' => $email], $error ? 401 : 200);
    }

    // ================================================================ admin

    private function admin(string $method, string $path, array $user): void
    {
        $v = ['user' => $user];
        $m = [];

        if ($path === '/admin/logout' && $method === 'POST') {
            Http::logout();
            Http::redirect('/admin/login');
            return;
        }
        if ($path === '/admin' && $method === 'GET') {
            View::render('dashboard', $v + [
                'title' => 'Dashboard', 'nav' => 'dashboard', 'stats' => $this->store->stats(),
                'checks' => $this->store->checks(8), 'projects' => $this->store->projects(), 'upcoming' => $this->store->upcoming(),
            ]);
            return;
        }

        // ---- projects
        if ($path === '/admin/projects') {
            if ($method === 'POST') {
                $this->tryAction(function () {
                    $id = $this->store->createProject((string)($_POST['name'] ?? ''));
                    Http::flash('Project created. Download the project file for the encoder below.');
                    return '/admin/projects/' . rawurlencode($id);
                }, '/admin/projects');
                return;
            }
            View::render('projects', $v + ['title' => 'Projects', 'nav' => 'projects', 'projects' => $this->store->projects()]);
            return;
        }
        if ($path === '/admin/projects/import' && $method === 'POST') {
            $this->tryAction(function () {
                $json = (string)($_POST['json'] ?? '');
                if (isset($_FILES['file']) && is_uploaded_file((string)$_FILES['file']['tmp_name']) && (int)$_FILES['file']['size'] < 16384) {
                    $json = (string)file_get_contents((string)$_FILES['file']['tmp_name']);
                }
                $id = $this->store->importProject($json);
                Http::flash('Project imported.');
                return '/admin/projects/' . rawurlencode($id);
            }, '/admin/projects');
            return;
        }
        if (preg_match('#^/admin/projects/([A-Za-z0-9_-]{4,64})(/download)?$#', $path, $m)) {
            $project = $this->store->project($m[1]);
            if (!$project) {
                View::render('error', $v + ['title' => 'Not found', 'message' => 'Unknown project.'], 404);
                return;
            }
            $url = '/admin/projects/' . rawurlencode($project['id']);
            if (!empty($m[2]) && $method === 'POST') {
                if (!password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
                    Http::flash('Wrong password - the project file was not downloaded.', 'err');
                    Http::redirect($url);
                    return;
                }
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="pyp.project.json"');
                header('Cache-Control: no-store');
                echo json_encode($this->store->projectFile($project['id']), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                return;
            }
            if ($method === 'POST') {
                $this->tryAction(function () use ($project, $url) {
                    $this->store->renameProject($project['id'], (string)($_POST['name'] ?? ''));
                    Http::flash('Project renamed.');
                    return $url;
                }, $url);
                return;
            }
            View::render('project', $v + [
                'title' => $project['name'], 'nav' => 'projects', 'project' => $project,
                'licenses' => $this->store->licenses(['project' => $project['id']]),
                'apiUrl' => Http::baseUrl() . '/api/v1/license',
            ]);
            return;
        }

        // ---- licenses
        if ($path === '/admin/licenses') {
            if ($method === 'POST') {
                $this->saveLicense(null, $v);
                return;
            }
            $f = ['project' => (string)($_GET['project'] ?? ''), 'q' => trim((string)($_GET['q'] ?? '')),
                'status' => (string)($_GET['status'] ?? ''), 'type' => (string)($_GET['type'] ?? '')];
            View::render('licenses', $v + ['title' => 'Licenses', 'nav' => 'licenses', 'licenses' => $this->store->licenses($f),
                'filter' => $f, 'projects' => $this->store->projects(), 'types' => $this->store->types()]);
            return;
        }
        if ($path === '/admin/licenses/new' && $method === 'GET') {
            $projects = $this->store->projects();
            if (!$projects) {
                Http::flash('Create a project first.', 'err');
                Http::redirect('/admin/projects');
                return;
            }
            View::render('license_form', $v + ['title' => 'New license', 'nav' => 'licenses', 'license' => null, 'projects' => $projects,
                'types' => $this->store->types(), 'error' => null,
                'input' => ['project' => (string)($_GET['project'] ?? ''), 'ttl' => 3600, 'lock' => Store::DEFAULT_LOCK]]);
            return;
        }
        if (preg_match('#^/admin/licenses/(lic_[0-9a-f]{12})(?:/(revoke|restore|delete|reset-activation))?$#', $path, $m)) {
            $license = $this->store->license($m[1]);
            if (!$license) {
                View::render('error', $v + ['title' => 'Not found', 'message' => 'Unknown license.'], 404);
                return;
            }
            $url = '/admin/licenses/' . $license['id'];
            if ($method === 'POST' && !empty($m[2])) {
                if ($m[2] === 'delete') {
                    $this->store->deleteLicense($license['id']);
                    Http::flash('License deleted.');
                    Http::redirect('/admin/licenses');
                    return;
                }
                if ($m[2] === 'reset-activation') {
                    $this->store->resetLock($license['id']);
                    Http::flash('Activation reset. The next installation that checks this license will be locked to it.');
                    Http::redirect($url);
                    return;
                }
                $this->store->setRevoked($license['id'], $m[2] === 'revoke');
                Http::flash($m[2] === 'revoke'
                    ? 'License revoked. Installations stop working when their cached key expires (cache time: ' . $license['ttl'] . ' s).'
                    : 'License restored.');
                Http::redirect($url);
                return;
            }
            if ($method === 'POST') {
                $this->saveLicense($license, $v);
                return;
            }
            View::render('license', $v + ['title' => $license['customer'] !== '' ? $license['customer'] : $license['id'], 'nav' => 'licenses',
                'license' => $license, 'checks' => $this->store->checks(50, $license['id']), 'types' => $this->store->types(),
                'input' => self::licenseToInput($license), 'projects' => $this->store->projects(), 'error' => null]);
            return;
        }

        // ---- checks log
        if ($path === '/admin/checks' && $method === 'GET') {
            $status = (string)($_GET['status'] ?? '');
            View::render('checks', $v + ['title' => 'Activity', 'nav' => 'checks', 'checks' => $this->store->checks(300, null, $status), 'status' => $status]);
            return;
        }

        // ---- account
        if ($path === '/admin/account') {
            $error = null;
            if ($method === 'POST') {
                if (!password_verify((string)($_POST['current'] ?? ''), $user['password_hash'])) {
                    $error = 'Your current password is wrong.';
                } elseif ((string)($_POST['password'] ?? '') !== (string)($_POST['password2'] ?? '')) {
                    $error = 'The new passwords do not match.';
                } else {
                    try {
                        $this->store->setPassword((int)$user['id'], (string)$_POST['password']);
                        Http::login((int)$user['id']);
                        Http::flash('Password changed.');
                        Http::redirect('/admin/account');
                        return;
                    } catch (\InvalidArgumentException $e) {
                        $error = $e->getMessage();
                    }
                }
            }
            View::render('account', $v + ['title' => 'Account', 'nav' => 'account', 'error' => $error], $error ? 422 : 200);
            return;
        }

        View::render('error', $v + ['title' => 'Not found', 'message' => 'This page does not exist.'], 404);
    }

    private function saveLicense(?array $license, array $v): void
    {
        try {
            $data = Store::licenseInput($_POST);
            if ($license === null) {
                $id = $this->store->createLicense((string)($_POST['project'] ?? ''), $data);
                Http::flash('License created. Send the key to your customer.');
            } else {
                $id = $license['id'];
                $this->store->updateLicense($id, $data);
                Http::flash('License saved. Running installations pick up changes when their cached key expires.');
            }
            Http::redirect('/admin/licenses/' . $id);
        } catch (\InvalidArgumentException $e) {
            $common = $v + ['nav' => 'licenses', 'projects' => $this->store->projects(), 'types' => $this->store->types(),
                'input' => $_POST + ['lock' => []], 'error' => $e->getMessage()];
            if ($license === null) {
                View::render('license_form', $common + ['title' => 'New license', 'license' => null], 422);
            } else {
                View::render('license', $common + ['title' => $license['id'], 'license' => $license, 'checks' => $this->store->checks(50, $license['id'])], 422);
            }
        }
    }

    private static function licenseToInput(array $l): array
    {
        $day = static fn(?string $iso): string => $iso ? substr($iso, 0, 10) : '';
        return [
            'project' => $l['project_id'], 'customer' => $l['customer'], 'email' => $l['email'], 'type' => $l['type'],
            'expires' => $day($l['expires_at']), 'support_until' => $day($l['support_until']), 'updates_until' => $day($l['updates_until']),
            'domains' => implode("\n", $l['domains']), 'ips' => implode("\n", $l['ips']), 'macs' => implode("\n", $l['macs']),
            'paths' => implode("\n", $l['paths']), 'lock' => $l['lock_fields'],
            'ttl' => $l['ttl'], 'message' => (string)$l['message'], 'note' => $l['note'],
        ];
    }

    /** Run an action; on validation errors flash the message and go back. */
    private function tryAction(callable $fn, string $back): void
    {
        try {
            Http::redirect($fn());
        } catch (\InvalidArgumentException $e) {
            Http::flash($e->getMessage(), 'err');
            Http::redirect($back);
        }
    }
}
