<?php
declare(strict_types=1);

namespace PypServer;

/** Request/response helpers, session, CSRF and re-authentication ("sudo mode"). */
final class Http
{
    /** Absolute lifetime of an admin session, independent of activity. */
    private const SESSION_MAX = 43200;
    /** Password confirmation stays valid this long for sensitive actions. */
    public const SUDO_SECONDS = 900;
    /** A sign-in waiting for its second factor expires after this time. */
    private const PENDING_2FA_SECONDS = 300;

    public static function method(): string
    {
        return strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function path(): string
    {
        $p = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $p = '/' . trim(rawurldecode($p), '/');
        return $p === '/' ? '/' : $p;
    }

    public static function isHttps(): bool
    {
        if (($base = Config::baseUrl()) !== null) {
            return str_starts_with($base, 'https://');
        }
        if (Config::trustProxy() && isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]);
            return strtolower($proto) === 'https';
        }
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    /**
     * The client address. Behind N trusted proxies, the client is the N-th entry from the RIGHT of
     * X-Forwarded-For: everything left of it was sent by the client itself and can be forged
     * (taking the first entry would let anybody bypass the rate limits with a fake header).
     */
    public static function clientIp(): string
    {
        $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $hops = Config::proxyHops();
        if ($hops > 0 && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $chain = array_values(array_filter(array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])), 'strlen'));
            $candidate = $chain[count($chain) - $hops] ?? null;
            if ($candidate !== null && filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
        return $remote;
    }

    public static function baseUrl(): string
    {
        if (($base = Config::baseUrl()) !== null) {
            return $base;
        }
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
            $host = 'localhost';
        }
        return (self::isHttps() ? 'https' : 'http') . '://' . $host;
    }

    public static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('X-Frame-Options: DENY');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' data:; "
            . "connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
        echo json_encode($data, JSON_UNESCAPED_SLASHES);
    }

    public static function redirect(string $path, int $status = 303): void
    {
        http_response_code($status);
        header('Location: ' . $path);
    }

    /** Only local admin paths are accepted as redirect targets (no open redirect). */
    public static function safeNext(?string $next, string $fallback = '/admin'): string
    {
        $next = (string)$next;
        return preg_match('#^/admin(/[A-Za-z0-9_\-./]*)?$#', $next) && !str_contains($next, '..') && !str_contains($next, '//')
            ? $next : $fallback;
    }

    // ---------------------------------------------------------------- session

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $dir = Config::dataDir() . '/sessions';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        session_save_path($dir);
        session_name(self::isHttps() ? '__Host-pyp_admin' : 'pyp_admin');
        session_set_cookie_params([
            // Strict: the admin cookie is never sent on requests started by other sites
            'lifetime' => 0, 'path' => '/', 'secure' => self::isHttps(), 'httponly' => true, 'samesite' => 'Strict',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string)max(Config::sessionIdle(), self::SESSION_MAX));
        @session_start();
        $now = time();
        $idle = isset($_SESSION['seen']) && $now - (int)$_SESSION['seen'] > Config::sessionIdle();
        $old = isset($_SESSION['born']) && $now - (int)$_SESSION['born'] > self::SESSION_MAX;
        if ($idle || $old) {
            $_SESSION = [];
            session_regenerate_id(true);
            if (isset($_COOKIE[session_name()])) {
                $_SESSION['flash'] = ['text' => 'Your session expired. Please sign in again.', 'type' => 'warn'];
            }
        }
        $_SESSION['born'] ??= $now;
        $_SESSION['seen'] = $now;
    }

    /** Fully signed in (after the second factor, if any). */
    public static function login(int $userId, int $epoch): void
    {
        session_regenerate_id(true);
        $now = time();
        $_SESSION = ['uid' => $userId, 'epoch' => $epoch, 'auth_at' => $now, 'born' => $now, 'seen' => $now,
            'csrf' => bin2hex(random_bytes(32))];
    }

    /** Password was right, the second factor is still missing. */
    public static function beginSecondFactor(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION = ['pending_uid' => $userId, 'pending_at' => time(), 'born' => time(), 'seen' => time(),
            'csrf' => bin2hex(random_bytes(32))];
    }

    public static function pendingUserId(): ?int
    {
        if (!isset($_SESSION['pending_uid']) || time() - (int)($_SESSION['pending_at'] ?? 0) > self::PENDING_2FA_SECONDS) {
            return null;
        }
        return (int)$_SESSION['pending_uid'];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function userId(): ?int
    {
        return isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null;
    }

    public static function sessionEpoch(): int
    {
        return (int)($_SESSION['epoch'] ?? -1);
    }

    public static function setSessionEpoch(int $epoch): void
    {
        $_SESSION['epoch'] = $epoch;
    }

    /** True while the password was confirmed within the last 15 minutes. */
    public static function inSudo(): bool
    {
        return isset($_SESSION['auth_at']) && time() - (int)$_SESSION['auth_at'] < self::SUDO_SECONDS;
    }

    public static function confirmSudo(): void
    {
        $_SESSION['auth_at'] = time();
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['csrf'];
    }

    public static function checkCsrf(): bool
    {
        $sent = (string)($_POST['_csrf'] ?? '');
        if ($sent === '' || !hash_equals(self::csrfToken(), $sent)) {
            return false;
        }
        // defense in depth: browsers send Origin on POST; its host must be this server
        $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin === '' || $origin === 'null') {
            return true;
        }
        $allowed = [strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), self::hostOf(self::baseUrl())];
        return in_array(self::hostOf($origin), $allowed, true);
    }

    private static function hostOf(string $url): string
    {
        $p = parse_url($url);
        return strtolower(($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : ''));
    }

    /** Session-scoped one-off values (2FA setup secret, recovery codes to show once). */
    public static function stash(string $key, mixed $value = null): mixed
    {
        if (func_num_args() === 2) {
            if ($value === null) {
                unset($_SESSION['stash'][$key]);
            } else {
                $_SESSION['stash'][$key] = $value;
            }
            return null;
        }
        return $_SESSION['stash'][$key] ?? null;
    }

    public static function flash(?string $message = null, string $type = 'ok'): ?array
    {
        if ($message !== null) {
            $_SESSION['flash'] = ['text' => $message, 'type' => $type];
            return null;
        }
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }
}
