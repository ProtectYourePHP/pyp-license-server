<?php
declare(strict_types=1);

namespace PypServer;

/** Encryption at rest for project secrets (XSalsa20-Poly1305 with the app key). */
final class Crypto
{
    public static function seal(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, Config::appKey()));
    }

    public static function open(string $sealed): string
    {
        $raw = strncmp($sealed, 'v1:', 3) === 0 ? base64_decode(substr($sealed, 3), true) : false;
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new \RuntimeException('Corrupt encrypted value');
        }
        $plain = sodium_crypto_secretbox_open(
            substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            Config::appKey()
        );
        if ($plain === false) {
            throw new \RuntimeException('Cannot decrypt project secret - wrong PYP_APP_KEY / app.key?');
        }
        return $plain;
    }
}
