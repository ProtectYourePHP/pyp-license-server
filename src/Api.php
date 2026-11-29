<?php
declare(strict_types=1);

namespace PypServer;

use Pyp\Loader;

/**
 * The license endpoint (protocol v1, see
 * https://github.com/ProtectYourePHP/ProtectYourePHP/blob/main/docs/license-protocol.md).
 */
final class Api
{
    public function __construct(private Store $store)
    {
    }

    public function handle(array $req, string $remoteAddr): array
    {
        $nonce = is_string($req['nonce'] ?? null) && strlen($req['nonce']) <= 64 ? $req['nonce'] : '';
        $base = ['v' => 1, 'nonce' => $nonce, 'issued_at' => gmdate('c'), 'ttl' => 0];
        $projectId = is_string($req['project'] ?? null) ? substr($req['project'], 0, 64) : '';
        $host = self::sanitizeHost($req['host'] ?? null);
        $log = [
            'project_id' => $projectId, 'license_id' => null, 'status' => 'invalid', 'domain' => $host['domain'],
            'ips' => $host['ips'], 'path' => $host['path'], 'remote_addr' => $remoteAddr,
            'php' => is_string($req['php'] ?? null) ? $req['php'] : '', 'loader' => is_string($req['loader'] ?? null) ? $req['loader'] : '',
        ];

        $project = $projectId !== '' ? $this->store->project($projectId) : null;
        if (!$project || ($req['v'] ?? null) !== 1 || $nonce === '') {
            $log['project_id'] = $project ? $projectId : null;
            $log['status'] = $project ? 'bad_request' : 'unknown_project';
            $this->store->logCheck($log);
            // cannot sign for an unknown project - the loader rejects unsigned answers as "invalid"
            return $base + ['status' => 'invalid', 'message' => null, 'signature' => ''];
        }

        $key = is_string($req['license'] ?? null) ? Loader::normalizeKey($req['license']) : '';
        $lic = $key !== '' ? $this->store->licenseByKey($key) : null;
        $resp = $base + ['status' => 'ok', 'message' => null, 'license' => null, 'key' => null];

        if (!$lic || $lic['project_id'] !== $projectId) {
            $resp['status'] = 'invalid';
        } else {
            $log['license_id'] = $lic['id'];
            $resp['message'] = $lic['message'];
            $resp['license'] = self::licenseView($lic, false);   // configured restrictions first
            if ($lic['revoked']) {
                $resp['status'] = 'revoked';
            } elseif (($reason = Loader::checkRestrictions($resp['license'], $host)) !== null) {
                $resp['status'] = $reason === 'expired' ? 'expired' : 'not_authorized';
            } elseif ($lic['lock_fields']) {
                // Lock to the first installation that activates the license. A CLI check (cron job,
                // installer, artisan) has no request and reports the machine's hostname as domain:
                // it must not become the locked domain - the first web request locks instead.
                $cliDomain = $host['sapi'] === 'cli' && in_array('domain', $lic['lock_fields'], true);
                if ($lic['locked_at'] === null && !$cliDomain) {
                    $this->store->lockLicense($lic['id'], $lic['lock_fields'], $host);
                    $lic = $this->store->licenseByKey($key);   // re-read: a concurrent activation may have won
                }
                $resp['license'] = self::licenseView($lic);
                if (self::lockMismatch($lic, $host) !== null) {
                    $resp['status'] = 'not_authorized';
                    $resp['message'] = $lic['message']
                        ?? 'This license is already activated on another installation. Ask your vendor to reset the activation.';
                }
            }
        }

        if ($resp['status'] === 'ok') {
            $epk = is_string($req['epk'] ?? null) ? base64_decode($req['epk'], true) : false;
            if ($epk === false || strlen($epk) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
                $resp['status'] = 'invalid';
            } else {
                $resp['ttl'] = $lic['ttl'];
                $share = Loader::projectShare((string)base64_decode(Crypto::open($project['secret_enc']), true));
                $resp['key'] = base64_encode(sodium_crypto_box_seal($share, $epk));
                $this->store->touchLicense($lic['id'], $host['domain']);
            }
        }

        $log['status'] = $resp['status'];
        $this->store->logCheck($log);

        $resp['signature'] = base64_encode(sodium_crypto_sign_detached(
            Loader::canonical($resp),
            (string)base64_decode(Crypto::open($project['sign_secret_enc']), true)
        ));
        return $resp;
    }

    /**
     * The license as sent to the loader. Once activated, the locked values replace the configured
     * lists, so the loader's local re-check enforces the lock too.
     */
    private static function licenseView(array $l, bool $withLock = true): array
    {
        $empty = static fn($v) => $v === null || $v === '' ? null : $v;
        $lock = $withLock ? self::activeLock($l) : ['domain' => null, 'ips' => [], 'macs' => [], 'path' => null];
        return [
            'id' => $l['id'],
            'type' => $empty($l['type']),
            'expires_at' => $l['expires_at'],
            'support_until' => $l['support_until'],
            'updates_until' => $l['updates_until'],
            'domains' => $lock['domain'] !== null ? [$lock['domain']] : $l['domains'],
            'ips' => $lock['ips'] ?: $l['ips'],
            'macs' => $lock['macs'] ?: $l['macs'],
            'paths' => $lock['path'] !== null ? [$lock['path']] : $l['paths'],
            // false: CLI runs without a domain do not pass domain restriction / lock (loader 1.6+ re-checks)
            'cli' => (bool)$l['cli'],
        ];
    }

    /** Locked values that are still enforced (the field is still selected for locking). */
    public static function activeLock(array $l): array
    {
        $on = static fn(string $f): bool => $l['locked_at'] !== null && in_array($f, $l['lock_fields'], true);
        return [
            'domain' => $on('domain') ? $l['locked_domain'] : null,
            'ips' => $on('ip') ? $l['locked_ips'] : [],
            'macs' => $on('mac') ? $l['locked_macs'] : [],
            'path' => $on('path') ? $l['locked_path'] : null,
        ];
    }

    /** @return string|null which locked value does not match (domain|ip|mac|path) */
    public static function lockMismatch(array $l, array $host): ?string
    {
        $lock = self::activeLock($l);
        // CLI runs without a configured domain (loader 1.3+) have none to compare; they only pass the
        // domain lock when the license allows CLI runs without a domain
        $noDomain = ($host['sapi'] ?? 'web') === 'cli' && $host['domain'] === '' && !empty($l['cli']);
        if ($lock['domain'] !== null && !$noDomain && strcasecmp($lock['domain'], $host['domain']) !== 0) {
            return 'domain';
        }
        if ($lock['ips'] && !array_intersect($lock['ips'], $host['ips'])) {
            return 'ip';
        }
        if ($lock['macs'] && !array_intersect($lock['macs'], array_map('strtolower', $host['macs']))) {
            return 'mac';
        }
        if ($lock['path'] !== null) {
            $a = Loader::normalizePath($lock['path']);
            $b = Loader::normalizePath($host['path']);
            $same = preg_match('#^[a-z]:/#i', $a) ? strcasecmp($a, $b) === 0 : $a === $b;
            if (!$same) {
                return 'path';
            }
        }
        return null;
    }

    private static function sanitizeHost(mixed $h): array
    {
        $h = is_array($h) ? $h : [];
        $strings = static fn($v): array => array_values(array_filter((array)$v, 'is_string'));
        return [
            'domain' => is_string($h['domain'] ?? null) ? strtolower(substr($h['domain'], 0, 253)) : '',
            'ips' => array_slice($strings($h['ips'] ?? []), 0, 32),
            'macs' => array_slice($strings($h['macs'] ?? []), 0, 64),
            'path' => is_string($h['path'] ?? null) ? substr($h['path'], 0, 1024) : '',
            'sapi' => ($h['sapi'] ?? null) === 'cli' ? 'cli' : 'web',   // loaders before 1.2.1 do not report it
        ];
    }
}
