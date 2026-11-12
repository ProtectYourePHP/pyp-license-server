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
            'ips' => $host['ips'], 'remote_addr' => $remoteAddr,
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
            $resp['license'] = [
                'id' => $lic['id'],
                'expires_at' => $lic['expires_at'],
                'domains' => $lic['domains'],
                'ips' => $lic['ips'],
                'macs' => $lic['macs'],
            ];
            if ($lic['revoked']) {
                $resp['status'] = 'revoked';
            } elseif (($reason = Loader::checkRestrictions($resp['license'], $host)) !== null) {
                $resp['status'] = $reason === 'expired' ? 'expired' : 'not_authorized';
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

    private static function sanitizeHost(mixed $h): array
    {
        $h = is_array($h) ? $h : [];
        $strings = static fn($v): array => array_values(array_filter((array)$v, 'is_string'));
        return [
            'domain' => is_string($h['domain'] ?? null) ? strtolower(substr($h['domain'], 0, 253)) : '',
            'ips' => array_slice($strings($h['ips'] ?? []), 0, 32),
            'macs' => array_slice($strings($h['macs'] ?? []), 0, 64),
        ];
    }
}
