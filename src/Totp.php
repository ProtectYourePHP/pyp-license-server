<?php
declare(strict_types=1);

namespace PypServer;

/** Time-based one-time passwords (RFC 6238: HMAC-SHA1, 6 digits, 30 s steps) and recovery codes. */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    public const STEP = 30;

    /** 160 bit secret, base32 encoded (what authenticator apps expect). */
    public static function newSecret(): string
    {
        return self::base32(random_bytes(20));
    }

    public static function uri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=' . self::STEP;
    }

    public static function code(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), self::unbase32($secret), true);
        $o = ord($hash[19]) & 0x0f;
        $n = ((ord($hash[$o]) & 0x7f) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);
        return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a code within +-1 step (clock drift). Steps up to $lastStep were already used and are
     * refused, so an intercepted code cannot be replayed.
     *
     * @return int|null the matching step (store it as the new $lastStep), or null
     */
    public static function verify(string $secret, string $code, int $lastStep, ?int $now = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (!preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $current = intdiv($now ?? time(), self::STEP);
        $match = null;
        foreach ([$current - 1, $current, $current + 1] as $step) {
            // compare every candidate (no early exit) to keep the timing independent of the match
            if (hash_equals(self::code($secret, $step), $code) && $step > $lastStep) {
                $match = $step;
            }
        }
        return $match;
    }

    /** @return string[] ten codes like "k7wq-3mzp-xr" (50 bit each) */
    public static function recoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $s = strtolower(self::base32(random_bytes(7)));   // 56 bit -> 12 chars, we use 10
            $codes[] = substr($s, 0, 4) . '-' . substr($s, 4, 4) . '-' . substr($s, 8, 2);
        }
        return $codes;
    }

    public static function normalizeRecovery(string $code): string
    {
        return strtolower(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    public static function base32(string $bin): string
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }
        return $out;
    }

    public static function unbase32(string $s): string
    {
        $bits = '';
        foreach (str_split(strtoupper(rtrim($s, '='))) as $c) {
            $v = strpos(self::ALPHABET, $c);
            if ($v === false) {
                throw new \InvalidArgumentException('Invalid base32 secret');
            }
            $bits .= str_pad(decbin($v), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }
        return $out;
    }
}
