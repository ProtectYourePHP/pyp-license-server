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
 *   PYP_TRUST_PROXY     "1" to use X-Forwarded-For / X-Forwarded-Proto
 */
final class Config
{
    private static ?string $key = null;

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

    public static function trustProxy(): bool
    {
        return getenv('PYP_TRUST_PROXY') === '1';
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
