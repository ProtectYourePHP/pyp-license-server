<?php
declare(strict_types=1);

namespace PypServer;

final class Db
{
    private static ?\PDO $pdo = null;

    private const MIGRATIONS = [
        1 => [
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                email TEXT NOT NULL UNIQUE COLLATE NOCASE,
                password_hash TEXT NOT NULL,
                created_at TEXT NOT NULL,
                last_login_at TEXT
            )',
            'CREATE TABLE projects (
                id TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                secret_enc TEXT NOT NULL,
                sign_public TEXT NOT NULL,
                sign_secret_enc TEXT NOT NULL,
                created_at TEXT NOT NULL
            )',
            'CREATE TABLE licenses (
                id TEXT PRIMARY KEY,
                license_key TEXT NOT NULL UNIQUE,
                project_id TEXT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
                customer TEXT NOT NULL DEFAULT \'\',
                email TEXT NOT NULL DEFAULT \'\',
                expires_at TEXT,
                domains TEXT NOT NULL DEFAULT \'[]\',
                ips TEXT NOT NULL DEFAULT \'[]\',
                macs TEXT NOT NULL DEFAULT \'[]\',
                ttl INTEGER NOT NULL DEFAULT 3600,
                message TEXT,
                note TEXT NOT NULL DEFAULT \'\',
                revoked INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                last_seen_at TEXT,
                last_domain TEXT
            )',
            'CREATE INDEX licenses_project ON licenses(project_id)',
            'CREATE TABLE checks (
                id INTEGER PRIMARY KEY,
                at TEXT NOT NULL,
                project_id TEXT,
                license_id TEXT,
                status TEXT NOT NULL,
                domain TEXT,
                ips TEXT,
                remote_addr TEXT,
                php TEXT,
                loader TEXT
            )',
            'CREATE INDEX checks_at ON checks(at)',
            'CREATE INDEX checks_license ON checks(license_id)',
            'CREATE TABLE rate (bucket TEXT PRIMARY KEY, win INTEGER NOT NULL, n INTEGER NOT NULL)',
        ],
        // license type, support/update periods, path restriction, lock to the first activation
        2 => [
            "ALTER TABLE licenses ADD COLUMN type TEXT NOT NULL DEFAULT ''",
            'ALTER TABLE licenses ADD COLUMN support_until TEXT',
            'ALTER TABLE licenses ADD COLUMN updates_until TEXT',
            "ALTER TABLE licenses ADD COLUMN paths TEXT NOT NULL DEFAULT '[]'",
            "ALTER TABLE licenses ADD COLUMN lock_fields TEXT NOT NULL DEFAULT '[]'",
            'ALTER TABLE licenses ADD COLUMN locked_at TEXT',
            'ALTER TABLE licenses ADD COLUMN locked_domain TEXT',
            "ALTER TABLE licenses ADD COLUMN locked_ips TEXT NOT NULL DEFAULT '[]'",
            "ALTER TABLE licenses ADD COLUMN locked_macs TEXT NOT NULL DEFAULT '[]'",
            'ALTER TABLE licenses ADD COLUMN locked_path TEXT',
            'ALTER TABLE checks ADD COLUMN path TEXT',
        ],
        // security: two-factor authentication, session revocation, audit log, license keys
        // encrypted at rest (license_key now holds a keyed hash for lookups, see migrateKeys())
        3 => [
            'ALTER TABLE users ADD COLUMN totp_secret_enc TEXT',
            'ALTER TABLE users ADD COLUMN totp_last_step INTEGER NOT NULL DEFAULT 0',
            "ALTER TABLE users ADD COLUMN recovery_codes TEXT NOT NULL DEFAULT '[]'",
            'ALTER TABLE users ADD COLUMN session_epoch INTEGER NOT NULL DEFAULT 0',
            'ALTER TABLE licenses ADD COLUMN key_enc TEXT',
            "ALTER TABLE licenses ADD COLUMN key_prefix TEXT NOT NULL DEFAULT ''",
            "CREATE TABLE audit (
                id INTEGER PRIMARY KEY,
                at TEXT NOT NULL,
                user_id INTEGER,
                user_email TEXT,
                action TEXT NOT NULL,
                target TEXT,
                ip TEXT NOT NULL DEFAULT '',
                detail TEXT
            )",
            'CREATE INDEX audit_at ON audit(at)',
            'CREATE INDEX audit_action ON audit(action)',
            [self::class, 'migrateKeys'],
        ],
        // "cli": may CLI runs without a domain skip domain restriction and lock? Existing licenses: yes
        // (unchanged behaviour), new licenses: no by default (protocol 1.6)
        4 => [
            'ALTER TABLE licenses ADD COLUMN cli INTEGER NOT NULL DEFAULT 1',
        ],
        // server settings made in the admin (public base URL)
        5 => [
            'CREATE TABLE settings (name TEXT PRIMARY KEY, value TEXT NOT NULL, updated_at TEXT NOT NULL)',
        ],
    ];

    public static function pdo(): \PDO
    {
        if (self::$pdo === null) {
            $pdo = new \PDO('sqlite:' . Config::dbPath(), null, null, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');
            $pdo->exec('PRAGMA foreign_keys = ON');
            // deleted and overwritten data (old license keys, secrets) is zeroed, not left in free pages
            $pdo->exec('PRAGMA secure_delete = ON');
            @chmod(Config::dbPath(), 0600);
            self::$pdo = $pdo;
            self::migrate($pdo);
        }
        return self::$pdo;
    }

    private static function migrate(\PDO $pdo): void
    {
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() >= max(array_keys(self::MIGRATIONS))) {
            return;
        }
        $pdo->exec('BEGIN IMMEDIATE');   // serialises concurrent first requests
        try {
            $version = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
            foreach (self::MIGRATIONS as $v => $statements) {
                if ($v <= $version) {
                    continue;
                }
                foreach ($statements as $sql) {
                    is_array($sql) ? $sql($pdo) : $pdo->exec($sql);
                }
                $pdo->exec('PRAGMA user_version = ' . (int)$v);
            }
            $pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    /** Move plaintext license keys to key_enc (encrypted) + license_key (keyed hash). */
    private static function migrateKeys(\PDO $pdo): void
    {
        $rows = $pdo->query("SELECT id, license_key FROM licenses WHERE key_enc IS NULL")->fetchAll();
        $upd = $pdo->prepare('UPDATE licenses SET license_key = ?, key_enc = ?, key_prefix = ? WHERE id = ?');
        foreach ($rows as $r) {
            $key = (string)$r['license_key'];
            $upd->execute([Store::keyHash($key), Crypto::seal($key), Store::keyPrefix($key), $r['id']]);
        }
    }
}
