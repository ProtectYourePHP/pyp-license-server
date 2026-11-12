<?php
declare(strict_types=1);

namespace PypServer;

use Pyp\Loader;

/** All database access. */
final class Store
{
    public function __construct(private \PDO $db)
    {
    }

    public static function now(): string
    {
        return gmdate('Y-m-d\TH:i:s\Z');
    }

    // ---------------------------------------------------------------- users

    public function userCount(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function userByEmail(string $email): ?array
    {
        $s = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $s->execute([$email]);
        return $s->fetch() ?: null;
    }

    public function user(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function createUser(string $email, string $password): int
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Please enter a valid e-mail address.');
        }
        self::assertPassword($password);
        $this->db->prepare('INSERT INTO users (email, password_hash, created_at) VALUES (?, ?, ?)')
            ->execute([$email, password_hash($password, PASSWORD_DEFAULT), self::now()]);
        return (int)$this->db->lastInsertId();
    }

    public function setPassword(int $id, string $password): void
    {
        self::assertPassword($password);
        $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function touchLogin(int $id, string $password, string $hash): void
    {
        $this->db->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')->execute([self::now(), $id]);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        }
    }

    private static function assertPassword(string $p): void
    {
        if (strlen($p) < 12) {
            throw new \InvalidArgumentException('The password must have at least 12 characters.');
        }
    }

    // ---------------------------------------------------------------- projects

    public function projects(): array
    {
        return $this->db->query(
            'SELECT p.id, p.name, p.created_at, p.sign_public,
                    (SELECT COUNT(*) FROM licenses l WHERE l.project_id = p.id) AS licenses
             FROM projects p ORDER BY p.created_at DESC'
        )->fetchAll();
    }

    public function project(string $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM projects WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    /** Creates a project exactly like "pyp init" does. */
    public function createProject(string $name): string
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 120) {
            throw new \InvalidArgumentException('Please enter a project name (max. 120 characters).');
        }
        $kp = sodium_crypto_sign_keypair();
        return $this->insertProject([
            'project' => 'prj_' . bin2hex(random_bytes(6)),
            'name' => $name,
            'secret' => base64_encode(random_bytes(32)),
            'sign_public' => base64_encode(sodium_crypto_sign_publickey($kp)),
            'sign_secret' => base64_encode(sodium_crypto_sign_secretkey($kp)),
        ]);
    }

    /** Import an existing pyp.project.json (from "pyp init"). */
    public function importProject(string $json): string
    {
        $p = json_decode($json, true);
        $secret = is_array($p) ? base64_decode((string)($p['secret'] ?? ''), true) : false;
        $pk = is_array($p) ? base64_decode((string)($p['sign_public'] ?? ''), true) : false;
        $sk = is_array($p) ? base64_decode((string)($p['sign_secret'] ?? ''), true) : false;
        if (!is_array($p) || !preg_match('/^[A-Za-z0-9_-]{4,64}$/', (string)($p['project'] ?? ''))
            || $secret === false || strlen($secret) !== 32
            || $pk === false || strlen($pk) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || $sk === false || strlen($sk) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES
            || sodium_crypto_sign_publickey_from_secretkey($sk) !== $pk) {
            throw new \InvalidArgumentException('This is not a valid pyp.project.json file.');
        }
        if ($this->project($p['project'])) {
            throw new \InvalidArgumentException('A project with this id already exists.');
        }
        $p['name'] = trim((string)($p['name'] ?? '')) ?: $p['project'];
        return $this->insertProject($p);
    }

    private function insertProject(array $p): string
    {
        $this->db->prepare('INSERT INTO projects (id, name, secret_enc, sign_public, sign_secret_enc, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$p['project'], $p['name'], Crypto::seal($p['secret']), $p['sign_public'], Crypto::seal($p['sign_secret']), self::now()]);
        return $p['project'];
    }

    /** The pyp.project.json the encoder needs (contains secrets!). */
    public function projectFile(string $id): ?array
    {
        $p = $this->project($id);
        if (!$p) {
            return null;
        }
        return [
            'project' => $p['id'],
            'name' => $p['name'],
            'secret' => Crypto::open($p['secret_enc']),
            'sign_public' => $p['sign_public'],
            'sign_secret' => Crypto::open($p['sign_secret_enc']),
        ];
    }

    public function renameProject(string $id, string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 120) {
            throw new \InvalidArgumentException('Please enter a project name (max. 120 characters).');
        }
        $this->db->prepare('UPDATE projects SET name = ? WHERE id = ?')->execute([$name, $id]);
    }

    // ---------------------------------------------------------------- licenses

    public function licenses(array $f = []): array
    {
        $where = [];
        $args = [];
        if (!empty($f['project'])) {
            $where[] = 'l.project_id = ?';
            $args[] = $f['project'];
        }
        if (!empty($f['q'])) {
            $where[] = '(l.customer LIKE ? OR l.email LIKE ? OR l.license_key LIKE ? OR l.id LIKE ? OR l.note LIKE ? OR l.domains LIKE ?)';
            $q = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string)$f['q']) . '%';
            array_push($args, $q, $q, $q, $q, $q, $q);
        }
        if (($f['type'] ?? '') !== '') {
            $where[] = 'l.type = ?';
            $args[] = (string)$f['type'];
        }
        $status = (string)($f['status'] ?? '');
        if ($status === 'active') {
            $where[] = 'l.revoked = 0 AND (l.expires_at IS NULL OR l.expires_at > ?)';
            $args[] = self::now();
        } elseif ($status === 'expired') {
            $where[] = 'l.revoked = 0 AND l.expires_at IS NOT NULL AND l.expires_at <= ?';
            $args[] = self::now();
        } elseif ($status === 'revoked') {
            $where[] = 'l.revoked = 1';
        }
        $sql = 'SELECT l.*, p.name AS project_name FROM licenses l JOIN projects p ON p.id = l.project_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY l.created_at DESC LIMIT 500';
        $sql = str_replace('LIKE ?', "LIKE ? ESCAPE '\\'", $sql);
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return array_map([$this, 'decodeLicense'], $s->fetchAll());
    }

    public function license(string $id): ?array
    {
        $s = $this->db->prepare('SELECT l.*, p.name AS project_name FROM licenses l JOIN projects p ON p.id = l.project_id WHERE l.id = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        return $r ? $this->decodeLicense($r) : null;
    }

    public function licenseByKey(string $key): ?array
    {
        $s = $this->db->prepare('SELECT * FROM licenses WHERE license_key = ?');
        $s->execute([$key]);
        $r = $s->fetch();
        return $r ? $this->decodeLicense($r) : null;
    }

    /** Distinct license types in use (for suggestions and filters). */
    public function types(): array
    {
        return $this->db->query("SELECT DISTINCT type FROM licenses WHERE type <> '' ORDER BY type COLLATE NOCASE")->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function decodeLicense(array $r): array
    {
        foreach (['domains', 'ips', 'macs', 'paths', 'lock_fields', 'locked_ips', 'locked_macs'] as $k) {
            $r[$k] = json_decode((string)($r[$k] ?? '[]'), true) ?: [];
        }
        $r['revoked'] = (bool)$r['revoked'];
        $r['ttl'] = (int)$r['ttl'];
        $r['state'] = $r['revoked'] ? 'revoked' : ($r['expires_at'] !== null && $r['expires_at'] <= self::now() ? 'expired' : 'active');
        return $r;
    }

    /** Validate and normalise license form input. */
    public static function licenseInput(array $in): array
    {
        $list = static function ($v): array {
            return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string)$v) ?: []), 'strlen')));
        };
        $domains = array_map('strtolower', $list($in['domains'] ?? ''));
        foreach ($domains as $d) {
            if (!preg_match('/^(\*\.)?[a-z0-9]([a-z0-9-]{0,62}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,62}[a-z0-9])?)*$/', $d)
                && !filter_var($d, FILTER_VALIDATE_IP)) {
                throw new \InvalidArgumentException("Invalid domain: $d");
            }
        }
        $ips = $list($in['ips'] ?? '');
        foreach ($ips as $ip) {
            [$addr, $bits] = array_pad(explode('/', $ip, 2), 2, null);
            $max = str_contains((string)$addr, ':') ? 128 : 32;
            if (!filter_var($addr, FILTER_VALIDATE_IP) || ($bits !== null && (!ctype_digit($bits) || (int)$bits > $max))) {
                throw new \InvalidArgumentException("Invalid IP address or range: $ip");
            }
        }
        $macs = array_map(static fn($m) => strtolower(str_replace('-', ':', $m)), $list($in['macs'] ?? ''));
        foreach ($macs as $m) {
            if (!preg_match('/^([0-9a-f]{2}:){5}[0-9a-f]{2}$/', $m)) {
                throw new \InvalidArgumentException("Invalid MAC address: $m");
            }
        }
        $paths = array_map(static fn($p) => rtrim(str_replace('\\', '/', $p), '/') ?: '/', $list($in['paths'] ?? ''));
        foreach ($paths as $p) {
            if (!preg_match('#^(/|[A-Za-z]:/)[^\x00-\x1f*]*(/\*)?$#', $p)) {
                throw new \InvalidArgumentException("Invalid path: $p (absolute path, optionally ending in /*)");
            }
        }
        $date = static function (string $field, string $label) use ($in): ?string {
            $v = trim((string)($in[$field] ?? ''));
            if ($v === '') {
                return null;
            }
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v, new \DateTimeZone('UTC'));
            if (!$d || $d->format('Y-m-d') !== $v) {
                throw new \InvalidArgumentException("Please enter the $label as YYYY-MM-DD.");
            }
            return $d->format('Y-m-d') . 'T23:59:59Z';
        };
        $expires = $date('expires', 'expiry date') ?? '';
        $supportUntil = $date('support_until', 'end of support');
        $updatesUntil = $date('updates_until', 'end of updates');
        $type = trim((string)($in['type'] ?? ''));
        if (mb_strlen($type) > 50) {
            throw new \InvalidArgumentException('The type can have at most 50 characters.');
        }
        $lock = array_values(array_intersect(self::LOCK_FIELDS, (array)($in['lock'] ?? [])));
        $ttl = (int)($in['ttl'] ?? 3600);
        if ($ttl < 0 || $ttl > 604800) {
            throw new \InvalidArgumentException('The cache time must be between 0 and 604800 seconds.');
        }
        $email = trim((string)($in['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Please enter a valid e-mail address or leave it empty.');
        }
        $customer = trim((string)($in['customer'] ?? ''));
        $message = trim((string)($in['message'] ?? ''));
        $note = trim((string)($in['note'] ?? ''));
        if (mb_strlen($customer) > 200 || mb_strlen($message) > 500 || mb_strlen($note) > 2000) {
            throw new \InvalidArgumentException('Customer (200), message (500) or note (2000 characters) is too long.');
        }
        return [
            'customer' => $customer, 'email' => $email, 'type' => $type, 'expires_at' => $expires === '' ? null : $expires,
            'support_until' => $supportUntil, 'updates_until' => $updatesUntil,
            'domains' => $domains, 'ips' => $ips, 'macs' => $macs, 'paths' => $paths, 'lock_fields' => $lock, 'ttl' => $ttl,
            'message' => $message === '' ? null : $message, 'note' => $note,
        ];
    }

    /** What can be locked to the first activation. */
    public const LOCK_FIELDS = ['domain', 'ip', 'mac', 'path'];

    /** Preselected for new licenses: IPs and MACs change with containers, failover and cloud moves. */
    public const DEFAULT_LOCK = ['domain', 'path'];

    private const LICENSE_COLUMNS = ['customer', 'email', 'type', 'expires_at', 'support_until', 'updates_until',
        'domains', 'ips', 'macs', 'paths', 'lock_fields', 'ttl', 'message', 'note'];

    private static function licenseValues(array $d): array
    {
        $values = [];
        foreach (self::LICENSE_COLUMNS as $c) {
            $values[] = is_array($d[$c]) ? json_encode(array_values($d[$c])) : $d[$c];
        }
        return $values;
    }

    public function createLicense(string $projectId, array $d): string
    {
        if (!$this->project($projectId)) {
            throw new \InvalidArgumentException('Please choose a project.');
        }
        $id = 'lic_' . bin2hex(random_bytes(6));
        $now = self::now();
        $cols = implode(', ', self::LICENSE_COLUMNS);
        $marks = implode(', ', array_fill(0, count(self::LICENSE_COLUMNS), '?'));
        $this->db->prepare("INSERT INTO licenses (id, license_key, project_id, $cols, created_at, updated_at) VALUES (?, ?, ?, $marks, ?, ?)")
            ->execute(array_merge([$id, self::generateKey(), $projectId], self::licenseValues($d), [$now, $now]));
        return $id;
    }

    public function updateLicense(string $id, array $d): void
    {
        $set = implode(', ', array_map(static fn($c) => "$c = ?", self::LICENSE_COLUMNS));
        $this->db->prepare("UPDATE licenses SET $set, updated_at = ? WHERE id = ?")
            ->execute(array_merge(self::licenseValues($d), [self::now(), $id]));
    }

    /**
     * Lock the license to the installation of its first successful activation.
     * Only the first caller wins (conditional update), concurrent activations re-read the winner.
     */
    public function lockLicense(string $id, array $fields, array $host): void
    {
        $domain = in_array('domain', $fields, true) && $host['domain'] !== '' ? $host['domain'] : null;
        $ips = in_array('ip', $fields, true) ? $host['ips'] : [];
        $macs = in_array('mac', $fields, true) ? array_map('strtolower', $host['macs']) : [];
        $path = in_array('path', $fields, true) && $host['path'] !== '' ? $host['path'] : null;
        $this->db->prepare('UPDATE licenses SET locked_at = ?, locked_domain = ?, locked_ips = ?, locked_macs = ?, locked_path = ? WHERE id = ? AND locked_at IS NULL')
            ->execute([self::now(), $domain, json_encode(array_values($ips)), json_encode(array_values($macs)), $path, $id]);
    }

    public function resetLock(string $id): void
    {
        $this->db->prepare("UPDATE licenses SET locked_at = NULL, locked_domain = NULL, locked_ips = '[]', locked_macs = '[]', locked_path = NULL, updated_at = ? WHERE id = ?")
            ->execute([self::now(), $id]);
    }

    public function setRevoked(string $id, bool $revoked): void
    {
        $this->db->prepare('UPDATE licenses SET revoked = ?, updated_at = ? WHERE id = ?')->execute([(int)$revoked, self::now(), $id]);
    }

    public function deleteLicense(string $id): void
    {
        $this->db->prepare('DELETE FROM licenses WHERE id = ?')->execute([$id]);
    }

    public function touchLicense(string $id, string $domain): void
    {
        $this->db->prepare('UPDATE licenses SET last_seen_at = ?, last_domain = ? WHERE id = ?')->execute([self::now(), $domain, $id]);
    }

    /** 125 bit random key: PYP-XXXXX-XXXXX-XXXXX-XXXXX-XXXXX (Crockford base32). */
    public static function generateKey(): string
    {
        $alphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
        $groups = [];
        for ($g = 0; $g < 5; $g++) {
            $s = '';
            for ($i = 0; $i < 5; $i++) {
                $s .= $alphabet[random_int(0, 31)];
            }
            $groups[] = $s;
        }
        $key = 'PYP-' . implode('-', $groups);
        assert((bool)preg_match(Loader::KEY_PATTERN, $key));
        return $key;
    }

    // ---------------------------------------------------------------- checks + stats

    public function logCheck(array $c): void
    {
        $this->db->prepare('INSERT INTO checks (at, project_id, license_id, status, domain, ips, path, remote_addr, php, loader) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([self::now(), $c['project_id'], $c['license_id'], $c['status'], mb_substr((string)$c['domain'], 0, 253),
                json_encode(array_slice((array)$c['ips'], 0, 8)), mb_substr((string)($c['path'] ?? ''), 0, 1024),
                $c['remote_addr'], mb_substr((string)$c['php'], 0, 32), mb_substr((string)$c['loader'], 0, 32)]);
        if (random_int(1, 200) === 1) {
            $this->db->prepare('DELETE FROM checks WHERE at < ?')->execute([gmdate('Y-m-d\TH:i:s\Z', time() - 90 * 86400)]);
        }
    }

    public function checks(int $limit = 200, ?string $licenseId = null, ?string $status = null): array
    {
        $where = [];
        $args = [];
        if ($licenseId !== null) {
            $where[] = 'c.license_id = ?';
            $args[] = $licenseId;
        }
        if ($status !== null && $status !== '') {
            $where[] = 'c.status = ?';
            $args[] = $status;
        }
        $s = $this->db->prepare('SELECT c.*, l.customer FROM checks c LEFT JOIN licenses l ON l.id = c.license_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY c.id DESC LIMIT ' . max(1, min(1000, $limit)));
        $s->execute($args);
        return $s->fetchAll();
    }

    /** Active licenses whose license, support or update period ends within $days days. */
    public function upcoming(int $days = 30): array
    {
        $now = self::now();
        $until = gmdate('Y-m-d\TH:i:s\Z', time() + $days * 86400);
        $s = $this->db->prepare(
            'SELECT l.*, p.name AS project_name FROM licenses l JOIN projects p ON p.id = l.project_id
             WHERE l.revoked = 0 AND ((l.expires_at > ? AND l.expires_at <= ?) OR (l.support_until > ? AND l.support_until <= ?)
                                   OR (l.updates_until > ? AND l.updates_until <= ?))
             ORDER BY MIN(COALESCE(l.expires_at, \'9999\'), COALESCE(l.support_until, \'9999\'), COALESCE(l.updates_until, \'9999\')) LIMIT 10'
        );
        $s->execute([$now, $until, $now, $until, $now, $until]);
        return array_map([$this, 'decodeLicense'], $s->fetchAll());
    }

    public function stats(): array
    {
        $now = self::now();
        $since = gmdate('Y-m-d\TH:i:s\Z', time() - 86400);
        $one = function (string $sql, array $a = []) {
            $s = $this->db->prepare($sql);
            $s->execute($a);
            return (int)$s->fetchColumn();
        };
        return [
            'projects' => $one('SELECT COUNT(*) FROM projects'),
            'active' => $one('SELECT COUNT(*) FROM licenses WHERE revoked = 0 AND (expires_at IS NULL OR expires_at > ?)', [$now]),
            'expiring' => $one('SELECT COUNT(*) FROM licenses WHERE revoked = 0 AND expires_at > ? AND expires_at <= ?', [$now, gmdate('Y-m-d\TH:i:s\Z', time() + 30 * 86400)]),
            'activated' => $one('SELECT COUNT(*) FROM licenses WHERE locked_at IS NOT NULL AND revoked = 0'),
            'checks24' => $one('SELECT COUNT(*) FROM checks WHERE at >= ?', [$since]),
            'denied24' => $one("SELECT COUNT(*) FROM checks WHERE at >= ? AND status <> 'ok'", [$since]),
        ];
    }

    /** Fixed window counter; returns the number of hits in the current window. */
    public function hit(string $bucket, int $window): int
    {
        $win = intdiv(time(), $window);
        $this->db->prepare('INSERT INTO rate (bucket, win, n) VALUES (?, ?, 1)
                            ON CONFLICT(bucket) DO UPDATE SET n = CASE WHEN win = excluded.win THEN n + 1 ELSE 1 END, win = excluded.win')
            ->execute([$bucket, $win]);
        if (random_int(1, 500) === 1) {   // forget counters of past windows (one row per client address otherwise)
            $this->db->prepare('DELETE FROM rate WHERE bucket LIKE ? AND win < ?')->execute([strstr($bucket, ':', true) . ':%', $win]);
        }
        $s = $this->db->prepare('SELECT n FROM rate WHERE bucket = ?');
        $s->execute([$bucket]);
        return (int)$s->fetchColumn();
    }
}
