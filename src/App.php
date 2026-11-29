<?php
declare(strict_types=1);

namespace PypServer;

/** Front controller: routing and the admin UI controllers. */
final class App
{
    /** Failed sign-ins allowed per client address / per account in 15 minutes. */
    private const LOGIN_LIMIT_IP = 10;
    private const LOGIN_LIMIT_ACCOUNT = 20;

    private Store $store;

    public function __construct()
    {
        $this->store = new Store(Db::pdo());
        Config::setStoredBaseUrl($this->store->setting('base_url'));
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
            if ($path === '/admin/login/2fa') {
                $this->secondFactor($method);
                return;
            }
            if (Http::userId() === null && Http::pendingUserId() !== null) {
                Http::redirect('/admin/login/2fa');   // password ok, second factor still missing
                return;
            }
            $row = Http::userId() !== null ? $this->store->user(Http::userId()) : null;
            if (!$row || Http::sessionEpoch() !== (int)$row['session_epoch']) {
                // unknown session, deleted user, or signed out everywhere (password change)
                $wasSignedIn = Http::userId() !== null;
                Http::logout();
                if ($wasSignedIn) {
                    Http::flash('You were signed out. Please sign in again.', 'warn');
                }
                Http::redirect('/admin/login');
                return;
            }
            $this->admin($method, $path, $row);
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
            $ip = Http::clientIp();
            if ($this->store->hit('setup:' . $ip, 900) > 10) {
                $error = 'Too many attempts. Please wait 15 minutes.';
            } elseif (!hash_equals($token, trim((string)($_POST['token'] ?? '')))) {
                $error = 'The setup token is wrong. You find it in the file data/setup-token.txt on the server.';
            } elseif ((string)($_POST['password'] ?? '') !== (string)($_POST['password2'] ?? '')) {
                $error = 'The passwords do not match.';
            } else {
                try {
                    $id = $this->store->createUser(trim((string)($_POST['email'] ?? '')), (string)($_POST['password'] ?? ''));
                    Config::clearSetupToken();
                    $u = $this->store->user($id);
                    Http::login($id, (int)$u['session_epoch']);
                    $this->store->audit('setup', $u);
                    Http::flash('Welcome! Secure your account with two-factor authentication, then create your first project.');
                    Http::redirect('/admin/account/security');
                    return;
                } catch (\InvalidArgumentException $e) {
                    $error = $e->getMessage();
                }
            }
        }
        View::render('setup', ['title' => 'Set up', 'error' => $error, 'email' => (string)($_POST['email'] ?? ''), 'tokenFile' => Config::dataDir() . '/setup-token.txt'], $error ? 422 : 200);
    }

    private function loginThrottled(string $email): bool
    {
        return $this->store->hits('login:' . Http::clientIp(), 900) >= self::LOGIN_LIMIT_IP
            || ($email !== '' && $this->store->hits('login-account:' . strtolower($email), 900) >= self::LOGIN_LIMIT_ACCOUNT);
    }

    private function loginFailed(string $email, ?array $user, string $action): void
    {
        $this->store->hit('login:' . Http::clientIp(), 900);
        if ($email !== '') {
            $this->store->hit('login-account:' . strtolower($email), 900);
        }
        $this->store->audit($action, $user ?? ['id' => null, 'email' => mb_substr($email, 0, 254)]);
    }

    private function login(string $method): void
    {
        if (isset($_GET['cancel'])) {
            Http::logout();
        }
        if (Http::userId() !== null && $method === 'GET') {
            Http::redirect('/admin');
            return;
        }
        $error = null;
        $status = 200;
        $email = trim((string)($_POST['email'] ?? ''));
        if ($method === 'POST') {
            if ($this->loginThrottled($email)) {
                $error = 'Too many failed sign-ins. Please wait 15 minutes.';
                $status = 429;
            } else {
                $user = $email !== '' && strlen($email) <= 254 ? $this->store->userByEmail($email) : null;
                $password = (string)($_POST['password'] ?? '');
                if (Store::verifyPassword($password, $user['password_hash'] ?? null)) {
                    $this->store->touchLogin((int)$user['id'], $password, $user['password_hash']);
                    if (!empty($user['totp_secret_enc'])) {
                        Http::beginSecondFactor((int)$user['id']);
                        Http::redirect('/admin/login/2fa');
                        return;
                    }
                    Http::login((int)$user['id'], (int)$user['session_epoch']);
                    $this->store->audit('login', $user);
                    Http::redirect('/admin');
                    return;
                }
                $this->loginFailed($email, $user, 'login.failed');
                $error = 'E-mail or password is wrong.';
                $status = 401;
            }
        }
        View::render('login', ['title' => 'Sign in', 'error' => $error, 'email' => $email], $status);
    }

    private function secondFactor(string $method): void
    {
        $uid = Http::pendingUserId();
        $user = $uid !== null ? $this->store->user($uid) : null;
        if (!$user || empty($user['totp_secret_enc'])) {
            Http::logout();
            Http::flash('Please sign in again.', 'warn');
            Http::redirect('/admin/login');
            return;
        }
        $error = null;
        $status = 200;
        if ($method === 'POST') {
            if ($this->loginThrottled($user['email'])) {
                $error = 'Too many failed attempts. Please wait 15 minutes.';
                $status = 429;
            } else {
                $how = $this->store->verifySecondFactor($user, trim((string)($_POST['code'] ?? '')));
                if ($how !== null) {
                    Http::login((int)$user['id'], (int)$user['session_epoch']);
                    $this->store->audit('login', $user, null, $how === 'recovery' ? 'with a recovery code' : 'with an authenticator code');
                    if ($how === 'recovery') {
                        $left = count(json_decode((string)$this->store->user((int)$user['id'])['recovery_codes'], true) ?: []);
                        Http::flash("You signed in with a recovery code. $left recovery codes are left - generate new ones if you lost your authenticator.", 'warn');
                    }
                    Http::redirect('/admin');
                    return;
                }
                $this->loginFailed($user['email'], $user, 'login.2fa_failed');
                $error = 'The code is wrong or was already used.';
                $status = 401;
            }
        }
        View::render('login_2fa', ['title' => 'Two-factor authentication', 'error' => $error], $status);
    }

    /** Sensitive actions need a password confirmation within the last 15 minutes. */
    private function requireSudo(string $back): bool
    {
        if (Http::inSudo()) {
            return true;
        }
        Http::flash('Confirm your password, then repeat the action.', 'info');
        Http::redirect('/admin/confirm?next=' . rawurlencode($back));
        return false;
    }

    private function confirm(string $method, array $user): void
    {
        $next = Http::safeNext((string)($_POST['next'] ?? $_GET['next'] ?? ''));
        $error = null;
        $status = 200;
        if ($method === 'POST') {
            $bucket = 'sudo:' . $user['id'];
            if ($this->store->hits($bucket, 900) >= 10) {
                $error = 'Too many failed attempts. Please wait 15 minutes.';
                $status = 429;
            } elseif (Store::verifyPassword((string)($_POST['password'] ?? ''), $user['password_hash'])) {
                Http::confirmSudo();
                $this->store->audit('sudo', $user);
                Http::redirect($next);
                return;
            } else {
                $this->store->hit($bucket, 900);
                $this->store->audit('sudo.failed', $user);
                $error = 'The password is wrong.';
                $status = 401;
            }
        }
        View::render('confirm', ['title' => 'Confirm access', 'error' => $error, 'next' => $next, 'email' => $user['email']], $status);
    }

    // ================================================================ admin

    private function admin(string $method, string $path, array $user): void
    {
        $viewUser = ['id' => (int)$user['id'], 'email' => $user['email'], 'totp_enabled' => !empty($user['totp_secret_enc'])];
        $v = ['user' => $viewUser, 'navCounts' => $this->store->navCounts()];
        $m = [];

        if ($path === '/admin/logout' && $method === 'POST') {
            $this->store->audit('logout', $user);
            Http::logout();
            Http::redirect('/admin/login');
            return;
        }
        if ($path === '/admin/confirm') {
            $this->confirm($method, $user);
            return;
        }
        // PYP_REQUIRE_2FA: nothing but the security settings until the second factor is set up
        if (Config::require2fa() && !$viewUser['totp_enabled'] && !str_starts_with($path, '/admin/account/')) {
            Http::flash('Two-factor authentication is required on this server. Set it up to continue.', 'warn');
            Http::redirect('/admin/account/security');
            return;
        }

        if ($path === '/admin' && $method === 'GET') {
            View::render('dashboard', $v + [
                'title' => 'Dashboard', 'nav' => 'dashboard', 'stats' => $this->store->stats(),
                'checks' => $this->store->checks(8), 'projects' => $this->store->projects(), 'upcoming' => $this->store->upcoming(),
                'security' => $this->securityChecklist($viewUser),
            ]);
            return;
        }

        // ---- projects
        if ($path === '/admin/projects') {
            if ($method === 'POST') {
                $this->tryAction(function () use ($user) {
                    $id = $this->store->createProject((string)($_POST['name'] ?? ''));
                    $this->store->audit('project.create', $user, $id);
                    Http::flash('Project created. Download the project file for the encoder below.');
                    return '/admin/projects/' . rawurlencode($id);
                }, '/admin/projects');
                return;
            }
            View::render('projects', $v + ['title' => 'Projects', 'nav' => 'projects', 'projects' => $this->store->projects()]);
            return;
        }
        if ($path === '/admin/projects/import' && $method === 'POST') {
            $this->tryAction(function () use ($user) {
                $json = (string)($_POST['json'] ?? '');
                if (isset($_FILES['file']) && is_uploaded_file((string)$_FILES['file']['tmp_name']) && (int)$_FILES['file']['size'] < 16384) {
                    $json = (string)file_get_contents((string)$_FILES['file']['tmp_name']);
                }
                $id = $this->store->importProject($json);
                $this->store->audit('project.import', $user, $id);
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
                if (!$this->requireSudo($url)) {
                    return;
                }
                $this->store->audit('project.download', $user, $project['id'], 'pyp.project.json with secrets');
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="pyp.project.json"');
                header('Cache-Control: no-store');
                header('X-Content-Type-Options: nosniff');
                echo json_encode($this->store->projectFile($project['id']), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                return;
            }
            if ($method === 'POST') {
                $this->tryAction(function () use ($project, $url, $user) {
                    $this->store->renameProject($project['id'], (string)($_POST['name'] ?? ''));
                    $this->store->audit('project.rename', $user, $project['id']);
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
                $this->saveLicense(null, $v, $user);
                return;
            }
            $f = ['project' => (string)($_GET['project'] ?? ''), 'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 200),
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
                    if (!$this->requireSudo($url)) {
                        return;
                    }
                    $this->store->deleteLicense($license['id']);
                    $this->store->audit('license.delete', $user, $license['id'], $license['customer'] !== '' ? $license['customer'] : null);
                    Http::flash('License deleted.');
                    Http::redirect('/admin/licenses');
                    return;
                }
                if ($m[2] === 'reset-activation') {
                    $this->store->resetLock($license['id']);
                    $this->store->audit('license.reset_activation', $user, $license['id'], $license['locked_domain']);
                    Http::flash('Activation reset. The next installation that checks this license will be locked to it.');
                    Http::redirect($url);
                    return;
                }
                $this->store->setRevoked($license['id'], $m[2] === 'revoke');
                $this->store->audit('license.' . $m[2], $user, $license['id']);
                Http::flash($m[2] === 'revoke'
                    ? 'License revoked. Installations stop working when their cached key expires (cache time: ' . $license['ttl'] . ' s).'
                    : 'License restored.');
                Http::redirect($url);
                return;
            }
            if ($method === 'POST') {
                $this->saveLicense($license, $v, $user);
                return;
            }
            View::render('license', $v + ['title' => $license['customer'] !== '' ? $license['customer'] : $license['id'], 'nav' => 'licenses',
                'license' => $license, 'checks' => $this->store->checks(50, $license['id']), 'types' => $this->store->types(),
                'input' => self::licenseToInput($license), 'projects' => $this->store->projects(), 'error' => null]);
            return;
        }

        // ---- logs
        if ($path === '/admin/checks' && $method === 'GET') {
            $status = (string)($_GET['status'] ?? '');
            View::render('checks', $v + ['title' => 'Activity', 'nav' => 'checks', 'checks' => $this->store->checks(300, null, $status), 'status' => $status]);
            return;
        }
        if ($path === '/admin/audit' && $method === 'GET') {
            $action = (string)($_GET['action'] ?? '');
            $actions = $this->store->auditActions();
            $action = in_array($action, $actions, true) ? $action : '';
            View::render('audit', $v + ['title' => 'Audit log', 'nav' => 'audit', 'events' => $this->store->auditEvents(300, $action),
                'action' => $action, 'actions' => $actions]);
            return;
        }

        // ---- account
        if ($path === '/admin/account') {
            $error = null;
            if ($method === 'POST') {
                $bucket = 'sudo:' . $user['id'];
                if ($this->store->hits($bucket, 900) >= 10) {
                    $error = 'Too many failed attempts. Please wait 15 minutes.';
                } elseif (!Store::verifyPassword((string)($_POST['current'] ?? ''), $user['password_hash'])) {
                    $this->store->hit($bucket, 900);
                    $this->store->audit('account.password_failed', $user);
                    $error = 'Your current password is wrong.';
                } elseif ((string)($_POST['password'] ?? '') !== (string)($_POST['password2'] ?? '')) {
                    $error = 'The new passwords do not match.';
                } else {
                    try {
                        $epoch = $this->store->setPassword((int)$user['id'], (string)$_POST['password']);
                        Http::login((int)$user['id'], $epoch);   // this session stays, all others end
                        $this->store->audit('account.password', $user);
                        Http::flash('Password changed. All other sessions were signed out.');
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
        if ($path === '/admin/account/sessions' && $method === 'POST') {
            Http::setSessionEpoch($this->store->bumpSessionEpoch((int)$user['id']));
            $this->store->audit('account.sessions_revoked', $user);
            Http::flash('All other sessions were signed out.');
            Http::redirect('/admin/account');
            return;
        }
        if ($path === '/admin/settings/server' || str_starts_with($path, '/admin/settings/server/')) {
            $this->serverSettings($method, $path, $user, $v);
            return;
        }
        if ($path === '/admin/account/security' || str_starts_with($path, '/admin/account/2fa/')) {
            $this->security($method, $path, $user, $v);
            return;
        }

        View::render('error', $v + ['title' => 'Not found', 'message' => 'This page does not exist.'], 404);
    }

    private function security(string $method, string $path, array $user, array $v): void
    {
        $back = '/admin/account/security';
        $enabled = !empty($user['totp_secret_enc']);
        $error = null;
        if ($method === 'POST') {
            switch ($path) {
                case '/admin/account/2fa/start':
                    if (!$enabled) {
                        Http::stash('totp_setup', Totp::newSecret());
                    }
                    Http::redirect($back);
                    return;
                case '/admin/account/2fa/cancel':
                    Http::stash('totp_setup', null);
                    Http::redirect($back);
                    return;
                case '/admin/account/2fa/enable':
                    $secret = Http::stash('totp_setup');
                    if ($enabled || !is_string($secret)) {
                        Http::redirect($back);
                        return;
                    }
                    $step = Totp::verify($secret, trim((string)($_POST['code'] ?? '')), 0);
                    if ($step === null) {
                        $error = 'The code is wrong. Check that the time on your phone is correct and try the next code.';
                        break;
                    }
                    Http::stash('recovery_show', $this->store->enableTotp((int)$user['id'], $secret, $step));
                    Http::stash('totp_setup', null);
                    // other sessions were opened without the second factor: end them
                    Http::setSessionEpoch($this->store->bumpSessionEpoch((int)$user['id']));
                    $this->store->audit('2fa.enable', $user);
                    Http::flash('Two-factor authentication is on.');
                    Http::redirect($back);
                    return;
                case '/admin/account/2fa/recovery':
                    if (!$enabled || !$this->requireSudo($back)) {
                        if (!$enabled) {
                            Http::redirect($back);
                        }
                        return;
                    }
                    Http::stash('recovery_show', $this->store->regenerateRecoveryCodes((int)$user['id']));
                    $this->store->audit('2fa.recovery_codes', $user);
                    Http::flash('New recovery codes generated. The old ones no longer work.');
                    Http::redirect($back);
                    return;
                case '/admin/account/2fa/disable':
                    if (Config::require2fa()) {
                        Http::flash('Two-factor authentication is required on this server and cannot be disabled.', 'err');
                        Http::redirect($back);
                        return;
                    }
                    if (!$enabled || !$this->requireSudo($back)) {
                        if (!$enabled) {
                            Http::redirect($back);
                        }
                        return;
                    }
                    $this->store->disableTotp((int)$user['id']);
                    $this->store->audit('2fa.disable', $user);
                    Http::flash('Two-factor authentication is off.', 'warn');
                    Http::redirect($back);
                    return;
                default:
                    View::render('error', $v + ['title' => 'Not found', 'message' => 'This page does not exist.'], 404);
                    return;
            }
        } elseif ($path !== $back) {
            Http::redirect($back);
            return;
        }

        $secret = Http::stash('totp_setup');
        $setup = !$enabled && is_string($secret)
            ? ['secret' => $secret, 'uri' => Totp::uri($secret, $user['email'], Config::appName())] : null;
        $codes = Http::stash('recovery_show');
        Http::stash('recovery_show', null);   // shown exactly once
        View::render('security', $v + [
            'title' => 'Security', 'nav' => 'security', 'totpEnabled' => $enabled, 'setup' => $setup,
            'recoveryCodes' => is_array($codes) ? $codes : null,
            'recoveryLeft' => count(json_decode((string)$user['recovery_codes'], true) ?: []), 'error' => $error,
        ], $error ? 422 : 200);
    }

    /**
     * Each item may carry an action: a link (href) or a one-click POST (post + fields) that resolves it.
     *
     * @return list<array{ok: bool, label: string, hint: string, action?: array}>
     */
    private function securityChecklist(array $viewUser): array
    {
        $suggested = self::suggestedBaseUrl();
        $key = Config::appKeyStatus();
        return [
            ['ok' => Http::isHttps(), 'label' => 'Admin and API are served over HTTPS',
                'hint' => 'Put a TLS reverse proxy in front of the server (set PYP_TRUST_PROXY=1) or enable HTTPS in your hosting.'],
            ['ok' => $viewUser['totp_enabled'], 'label' => 'Two-factor authentication is enabled for your account',
                'hint' => 'Set it up under Account > Security. PYP_REQUIRE_2FA=1 makes it mandatory for all admins.',
                'action' => ['href' => '/admin/account/security', 'label' => 'Set up']],
            ['ok' => $key['source'] === 'env', 'label' => 'App key is kept outside the data directory',
                'hint' => $key['source'] === 'env+file'
                    ? 'PYP_APP_KEY is set, but data/app.key still exists. Remove the file so a copy of the data directory reveals nothing.'
                    : 'Set PYP_APP_KEY so a copy of the data directory alone does not reveal project secrets and license keys.',
                'action' => ['href' => '/admin/settings/server#app-key', 'label' => 'Resolve']],
            ['ok' => Config::baseUrl() !== null, 'label' => 'Public base URL is configured',
                'hint' => 'Links and the license URL shown here should not depend on the Host header of a request.',
                'action' => ['post' => '/admin/settings/server/base-url', 'fields' => ['base_url' => $suggested, 'next' => '/admin'],
                    'label' => 'Apply ' . preg_replace('#^https?://#', '', $suggested),
                    'confirm' => "Save $suggested as the public base URL of this server?"]],
            ['ok' => Config::rateLimit() > 0, 'label' => 'License API rate limit is on',
                'hint' => 'PYP_RATE_LIMIT=0 disables it - only do that for tests.'],
        ];
    }

    /** The URL this admin is reached at right now (what an admin would usually configure). */
    private static function suggestedBaseUrl(): string
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/', $host)) {
            $host = 'localhost';
        }
        return (Http::isHttps() ? 'https' : 'http') . '://' . $host;
    }

    private function serverSettings(string $method, string $path, array $user, array $v): void
    {
        $back = '/admin/settings/server';
        $error = null;
        if ($method === 'POST') {
            switch ($path) {
                case '/admin/settings/server/base-url':
                    if (!$this->requireSudo($back)) {
                        return;
                    }
                    if (Config::baseUrlFromEnv()) {
                        Http::flash('PYP_BASE_URL is set in the environment and takes precedence. Change it there.', 'err');
                        Http::redirect($back);
                        return;
                    }
                    $raw = trim((string)($_POST['base_url'] ?? ''));
                    $url = $raw === '' ? null : Config::validBaseUrl($raw);
                    if ($raw !== '' && $url === null) {
                        $error = 'Enter a URL like https://licenses.example.com (no query string).';
                        break;
                    }
                    $this->store->setSetting('base_url', $url);
                    $this->store->audit('settings.base_url', $user, null, $url ?? 'removed');
                    Http::flash($url !== null ? "Public base URL set to $url." : 'Public base URL removed.');
                    Http::redirect(Http::safeNext((string)($_POST['next'] ?? ''), $back));
                    return;
                case '/admin/settings/server/reveal-key':
                    if (!$this->requireSudo($back)) {
                        return;
                    }
                    Http::stash('app_key_show', base64_encode(Config::appKey()));
                    $this->store->audit('settings.app_key_revealed', $user);
                    Http::redirect($back . '#app-key');
                    return;
                case '/admin/settings/server/delete-key-file':
                    if (!$this->requireSudo($back)) {
                        return;
                    }
                    $st = Config::appKeyStatus();
                    if ($st['source'] !== 'env+file' || !$st['matches']) {
                        Http::flash('data/app.key can only be removed once PYP_APP_KEY holds the same key.', 'err');
                    } elseif (!@unlink(Config::appKeyFile())) {
                        Http::flash('data/app.key could not be deleted. Remove it on the server.', 'err');
                    } else {
                        $this->store->audit('settings.app_key_file_removed', $user);
                        Http::flash('data/app.key removed. The app key now only exists in PYP_APP_KEY - keep a backup of it.');
                    }
                    Http::redirect($back . '#app-key');
                    return;
                default:
                    View::render('error', $v + ['title' => 'Not found', 'message' => 'This page does not exist.'], 404);
                    return;
            }
        } elseif ($path !== $back) {
            Http::redirect($back);
            return;
        }
        $shown = Http::stash('app_key_show');
        Http::stash('app_key_show', null);   // shown exactly once
        View::render('server', $v + [
            'title' => 'Server', 'nav' => 'server', 'error' => $error,
            'baseUrl' => Config::baseUrl(), 'baseUrlFromEnv' => Config::baseUrlFromEnv(),
            'suggestedBaseUrl' => self::suggestedBaseUrl(), 'appKey' => Config::appKeyStatus(),
            'appKeyFile' => Config::appKeyFile(), 'revealedKey' => is_string($shown) ? $shown : null,
        ], $error ? 422 : 200);
    }

    private function saveLicense(?array $license, array $v, array $user): void
    {
        try {
            $data = Store::licenseInput($_POST);
            if ($license === null) {
                $id = $this->store->createLicense((string)($_POST['project'] ?? ''), $data);
                $this->store->audit('license.create', $user, $id, $data['customer'] !== '' ? $data['customer'] : null);
                Http::flash('License created. Send the key to your customer.');
            } else {
                $id = $license['id'];
                $this->store->updateLicense($id, $data);
                $this->store->audit('license.update', $user, $id);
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
            'ttl' => $l['ttl'], 'message' => (string)$l['message'], 'note' => $l['note'], 'cli' => $l['cli'],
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
