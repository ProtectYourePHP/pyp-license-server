<?php
declare(strict_types=1);

namespace PypServer;

/**
 * Configuration from environment variables, with safe defaults:
 *   PYP_DATA_DIR        data directory (SQLite database, app key)    default ./data
 *   PYP_APP_KEY         base64, 32 bytes - encrypts project secrets  default data/app.key (generated)
 *   PYP_APP_NAME        name shown in the admin UI                    default "PYP License Server"
 *   PYP_RATE_LIMIT      license API requests per IP and minute        default 120
 *   PYP_ADMIN_EMAIL / PYP_ADMIN_PASSWORD   create the first admin automatically
 *   PYP_TRUST_PROXY     number of reverse proxies in front of the server ("1" = one proxy);
 *                       enables X-Forwarded-For / X-Forwarded-Proto        default 0
 *   PYP_BASE_URL        public URL, e.g. https://licenses.example.com      default from the request
 *   PYP_SESSION_IDLE    admin sign-out after this many idle seconds        default 3600
 *   PYP_REQUIRE_2FA     "1" = admins must set up two-factor authentication  default 0
 */
final class Config
{
    private static ?string $key = null;
    /** Base URL saved in the admin (settings table); PYP_BASE_URL takes precedence. */
    private static ?string $storedBaseUrl = null;

    public static function dataDir(): string
    {
        $dir = getenv('PYP_DATA_DIR') ?: dirname(__DIR__) . '/data';
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException("Cannot create data directory $dir");
        }
        return rtrim($dir, '\\/');
    }

    public static function dbPath(): string
    {
        return self::dataDir() . '/pyp.sqlite';
    }

    public static function appName(): string
    {
        return getenv('PYP_APP_NAME') ?: 'PYP License Server';
    }

    public static function rateLimit(): int
    {
        $v = getenv('PYP_RATE_LIMIT');
        return $v === false ? 120 : max(0, (int)$v);
    }

    /** How many proxies append to X-Forwarded-For (0 = do not trust forwarded headers). */
    public static function proxyHops(): int
    {
        return max(0, min(10, (int)getenv('PYP_TRUST_PROXY')));
    }

    public static function trustProxy(): bool
    {
        return self::proxyHops() > 0;
    }

    /** Configured public base URL without trailing slash, or null. */
    public static function baseUrl(): ?string
    {
        return self::validBaseUrl((string)getenv('PYP_BASE_URL')) ?? self::$storedBaseUrl;
    }

    public static function baseUrlFromEnv(): bool
    {
        return self::validBaseUrl((string)getenv('PYP_BASE_URL')) !== null;
    }

    public static function setStoredBaseUrl(?string $url): void
    {
        self::$storedBaseUrl = $url !== null ? self::validBaseUrl($url) : null;
    }

    /** "https://host[:port][/path]" without trailing slash, or null if invalid. */
    public static function validBaseUrl(string $v): ?string
    {
        $v = rtrim(trim($v), '/');
        return preg_match('#^https?://[A-Za-z0-9.\-]+(:\d+)?(/[A-Za-z0-9._~/-]*)?$#', $v) ? $v : null;
    }

    public static function sessionIdle(): int
    {
        $v = getenv('PYP_SESSION_IDLE');
        return $v === false || $v === '' ? 3600 : max(300, min(86400, (int)$v));
    }

    public static function require2fa(): bool
    {
        return getenv('PYP_REQUIRE_2FA') === '1';
    }

    public static function appKeyFromEnv(): bool
    {
        return (bool)getenv('PYP_APP_KEY');
    }

    public static function appKeyFile(): string
    {
        return self::dataDir() . '/app.key';
    }

    /**
     * Where the app key lives: env (only PYP_APP_KEY), env+file (PYP_APP_KEY set, data/app.key still
     * present), file (only data/app.key). With env+file, $matches tells if both hold the same key.
     *
     * @return array{source: string, matches: bool}
     */
    public static function appKeyStatus(): array
    {
        $file = self::appKeyFile();
        if (!self::appKeyFromEnv()) {
            return ['source' => 'file', 'matches' => false];
        }
        if (!is_file($file)) {
            return ['source' => 'env', 'matches' => false];
        }
        $k = base64_decode(trim((string)@file_get_contents($file)), true);
        return ['source' => 'env+file', 'matches' => $k !== false && hash_equals(self::appKey(), $k)];
    }

    /** Sub-key for keyed hashes (license key index, recovery codes), derived from the app key. */
    public static function indexKey(): string
    {
        static $k = null;
        return $k ??= sodium_crypto_kdf_derive_from_key(32, 1, 'pypindex', self::appKey());
    }

    /** 32 byte key that encrypts project secrets at rest. */
    public static function appKey(): string
    {
        if (self::$key !== null) {
            return self::$key;
        }
        $env = getenv('PYP_APP_KEY');
        if ($env) {
            $k = base64_decode($env, true);
            if ($k === false || strlen($k) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
                throw new \RuntimeException('PYP_APP_KEY must be 32 bytes, base64 encoded');
            }
            return self::$key = $k;
        }
        $file = self::dataDir() . '/app.key';
        if (!is_file($file)) {
            $tmp = $file . '.' . bin2hex(random_bytes(4));
            file_put_contents($tmp, base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)));
            @chmod($tmp, 0600);
            if (!@rename($tmp, $file)) {   // somebody else won the race
                @unlink($tmp);
            }
        }
        $k = base64_decode(trim((string)file_get_contents($file)), true);
        if ($k === false || strlen($k) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \RuntimeException("Invalid app key in $file");
        }
        return self::$key = $k;
    }

    /** One-time token required by the web setup (prevents strangers from claiming a fresh install). */
    public static function setupToken(): string
    {
        $file = self::dataDir() . '/setup-token.txt';
        if (!is_file($file)) {
            file_put_contents($file, bin2hex(random_bytes(12)) . "\n");
            @chmod($file, 0600);
        }
        return trim((string)file_get_contents($file));
    }

    public static function clearSetupToken(): void
    {
        @unlink(self::dataDir() . '/setup-token.txt');
    }
}
