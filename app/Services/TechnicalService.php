<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;
use App\Core\ValidationException;
use App\Core\Rbac;
use App\Core\Settings;

/**
 * TechnicalService — technical-admin operations (T-01..T-08).
 * The DB backup is a pure-PDO dump (no shell dependency, portable on XAMPP).
 */
final class TechnicalService
{
    /** W-07: hard min/max for safety-critical numeric settings. */
    private const BOUNDS = [
        'security.max_login_attempts'      => [3, 20],
        'security.lockout_minutes'         => [1, 1440],
        'security.session_timeout_minutes' => [5, 480],
        'tracking.secret_length'           => [20, 64],
        'upload.max_image_mb'              => [1, 50],
        'upload.max_pdf_mb'                => [1, 50],
        'upload.max_audio_mb'              => [1, 100],
        'upload.max_video_mb'              => [1, 100],
    ];

    // ── accounts (T-01, SEC-01) ──
    public static function createAccount(string $email, string $password, string $role, ?string $fullName): int
    {
        $email = trim(mb_strtolower($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException([['field' => 'email', 'key' => 'val.email']], ['email' => $email]);
        }
        if (strlen($password) < 12) {
            throw new ValidationException([['field' => 'password', 'key' => 'val.password.min']], ['email' => $email]);
        }
        if (!in_array($role, ['mediateur', 'technical_admin'], true)) {
            throw new AppException('val.in');
        }
        $exists = Database::val('SELECT 1 FROM users WHERE email = ?', [$email]);
        if ($exists !== null) {
            throw new ValidationException([['field' => 'email', 'key' => 'val.email.unique']], ['email' => $email]);
        }
        Database::run(
            'INSERT INTO users (email, password_hash, role, full_name) VALUES (?,?,?,?)',
            [$email, \App\Core\Auth::hashPassword($password), $role, $fullName !== '' ? $fullName : null]
        );
        $id = Database::lastId();
        Logger::audit(Rbac::userId() ?? null, 'account.create', 'user', $id, ['role' => $role]);
        return $id;
    }

    public static function setStatus(int $userId, string $status): void
    {
        if (!in_array($status, ['active', 'disabled'], true)) {
            throw new AppException('val.in');
        }
        if ((int) $userId === (Rbac::userId() ?? 0)) {
            throw new AppException('val.in');   // never disable yourself
        }
        Database::run('UPDATE users SET status = ? WHERE id = ?', [$status, $userId]);
        Logger::audit(Rbac::userId() ?? null, 'account.status', 'user', $userId, ['status' => $status]);
    }

    public static function resetPassword(int $userId, string $password): void
    {
        if (strlen($password) < 12) {
            throw new ValidationException([['field' => 'password', 'key' => 'val.password.min']], []);
        }
        // W-20: bump the session epoch — every live session of this account
        // dies on its next request
        Database::run(
            'UPDATE users SET password_hash = ?, session_epoch = session_epoch + 1 WHERE id = ?',
            [\App\Core\Auth::hashPassword($password), $userId]
        );
        Logger::security('account.password.reset', 'info', ['user_id' => $userId]);
        Logger::audit(Rbac::userId() ?? null, 'account.password_reset', 'user', $userId, []);
    }

    public static function accounts(): array
    {
        return Database::all(
            'SELECT id, email, role, full_name, status, last_login_at, created_at
             FROM users ORDER BY role, created_at'
        );
    }

    // ── settings (T-03, PR-04) ──
    public static function saveSetting(string $key, string $value): void
    {
        $row = Database::one(
            'SELECT setting_key, value_type FROM system_settings WHERE setting_key = ?', [$key]
        );
        if ($row === null) {
            throw new AppException('val.setting.invalid_value');
        }
        $ok = match ((string) $row['value_type']) {
            'int' => is_numeric($value),
            'bool' => in_array($value, ['0', '1'], true),
            default => mb_strlen($value) <= 500,
        };
        if (!$ok) {
            throw new AppException('val.setting.invalid_value');
        }
        // W-07: numeric settings accept only in-range values (0 would disable
        // the login lock entirely; negative values are nonsense)
        $bounds = self::BOUNDS[$key] ?? null;
        if ($bounds !== null) {
            $v = (int) $value;
            if ($v < $bounds[0] || $v > $bounds[1]) {
                throw new AppException('val.setting.invalid_value');
            }
        }
        Database::run(
            'UPDATE system_settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?',
            [$value, Rbac::userId(), $key]
        );
        Settings::loadAll();
        Logger::audit(Rbac::userId() ?? null, 'setting.update', 'setting', null, ['key' => $key]);
    }

    public static function settings(): array
    {
        return Database::all(
            'SELECT setting_key, setting_value, value_type, description, provisional, updated_at
             FROM system_settings ORDER BY setting_key'
        );
    }

    // ── role-space permissions view/edit (T-02, ADR-0004) ──
    public static function permissionMap(): array
    {
        return Database::all(
            'SELECT role, space, allowed FROM role_space_permissions ORDER BY role, space'
        );
    }

    public static function setPermission(string $role, string $space, bool $allowed): void
    {
        if (!in_array($role, ['citizen', 'mediateur', 'technical_admin'], true)
            || !in_array($space, ['citizen', 'administration', 'mediateur', 'technical_admin'], true)) {
            throw new AppException('val.in');
        }
        $upsert = Database::driver() === 'pgsql'
            ? 'INSERT INTO role_space_permissions (role, space, allowed) VALUES (?,?,?)
               ON CONFLICT (role, space) DO UPDATE SET allowed = EXCLUDED.allowed'
            : 'INSERT INTO role_space_permissions (role, space, allowed) VALUES (?,?,?)
               ON DUPLICATE KEY UPDATE allowed = VALUES(allowed)';
        Database::run($upsert, [$role, $space, $allowed ? 1 : 0]);
        Logger::audit(Rbac::userId() ?? null, 'permission.update', 'role_space_permissions', null,
            ['role' => $role, 'space' => $space, 'allowed' => $allowed]);
    }

    // ── logs (T-04/T-05) ──
    public static function auditLogs(int $page = 1): array
    {
        $per = 100;
        $offset = max(0, ($page - 1) * $per);
        return [
            'rows' => Database::all(
                "SELECT a.*, u.email AS actor_email FROM audit_logs a
                 LEFT JOIN users u ON u.id = a.actor_user_id
                 ORDER BY a.created_at DESC, a.id DESC LIMIT {$per} OFFSET {$offset}"
            ),
            'total' => (int) (Database::val('SELECT COUNT(*) FROM audit_logs') ?? 0),
        ];
    }

    public static function securityLogs(int $page = 1): array
    {
        $per = 100;
        $offset = max(0, ($page - 1) * $per);
        return [
            'rows' => Database::all(
                "SELECT s.*, u.email AS user_email FROM security_logs s
                 LEFT JOIN users u ON u.id = s.user_id
                 ORDER BY s.created_at DESC, s.id DESC LIMIT {$per} OFFSET {$offset}"
            ),
            'total' => (int) (Database::val('SELECT COUNT(*) FROM security_logs') ?? 0),
        ];
    }

    // ── backup (T-06, SEC-15): pure-PDO full dump ──
    public static function createBackup(): string
    {
        $dir = (string) ($GLOBALS['wasla_config']['app']['backup_path'] ?? '');
        if ($dir === '') {
            throw new \RuntimeException('backup path not configured');
        }
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('cannot create backup directory');
        }
        $file = $dir . '/wasla-backup-' . date('Ymd-His') . '.sql';
        $pdo = Database::pdo();
        $out = "-- WASLA backup " . date('c') . "\n";

        if (Database::driver() === 'pgsql') {
            $out .= "-- PostgreSQL data dump (generated columns excluded).\n\n";
            $tables = Database::all(
                "SELECT table_name FROM information_schema.tables
                 WHERE table_schema='public' AND table_type='BASE TABLE' ORDER BY table_name"
            );
            foreach ($tables as $table) {
                $t = (string) $table['table_name'];
                $cols = array_map(
                    static fn ($c): string => '"' . $c['column_name'] . '"',
                    Database::all(
                        "SELECT column_name FROM information_schema.columns
                         WHERE table_schema='public' AND table_name=? AND is_generated='NEVER'
                         ORDER BY ordinal_position",
                        [$t]
                    )
                );
                if ($cols === []) { continue; }
                $colList = implode(',', $cols);
                for ($offset = 0; true; $offset += 500) {
                    $rows = Database::all("SELECT {$colList} FROM \"{$t}\" ORDER BY 1 LIMIT 500 OFFSET {$offset}");
                    if ($rows === []) { break; }
                    foreach ($rows as $row) {
                        $vals = array_map(
                            static fn ($v): string => $v === null ? 'NULL' : $pdo->quote((string) $v),
                            array_values($row)
                        );
                        $out .= "INSERT INTO \"{$t}\" ({$colList}) VALUES (" . implode(',', $vals) . ");\n";
                    }
                }
                $out .= "\n";
            }
        } else {
            // W-22: the dump targets the CONFIGURED database, never a hardcoded name
            $dbName = (string) ($GLOBALS['wasla_config']['db']['name'] ?? 'wasla');
            $out .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nUSE `{$dbName}`;\n\n";
            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $t = (string) $table;
                $create = $pdo->query("SHOW CREATE TABLE `{$t}`")->fetch(\PDO::FETCH_NUM);
                $out .= "DROP TABLE IF EXISTS `{$t}`;\n" . ((string) $create[1]) . ";\n\n";
                $cols = array_map(
                    static fn ($c): string => '`' . $c['COLUMN_NAME'] . '`',
                    Database::all(
                        "SELECT COLUMN_NAME FROM information_schema.columns
                         WHERE table_schema = DATABASE() AND table_name = ?
                           AND COALESCE(GENERATION_EXPRESSION, '') = ''",
                        [$t]
                    )
                );
                $colList = implode(',', $cols);
                for ($offset = 0; true; $offset += 500) {
                    $rows = Database::all("SELECT {$colList} FROM `{$t}` LIMIT 500 OFFSET {$offset}");
                    if ($rows === []) { break; }
                    foreach ($rows as $row) {
                        $vals = array_map(
                            static fn ($v): string => $v === null ? 'NULL' : $pdo->quote((string) $v),
                            array_values($row)
                        );
                        $out .= "INSERT INTO `{$t}` ({$colList}) VALUES (" . implode(',', $vals) . ");\n";
                    }
                }
                $out .= "\n";
            }
            $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        }
        if (@file_put_contents($file, $out) === false) {
            throw new \RuntimeException('cannot write backup file');
        }
        @chmod($file, 0600);
        Logger::audit(Rbac::userId() ?? null, 'backup.create', 'system', null, ['file' => basename($file)]);
        return $file;
    }

    public static function latestBackup(): ?string
    {
        $dir = (string) ($GLOBALS['wasla_config']['app']['backup_path'] ?? '');
        $files = glob($dir . '/wasla-backup-*.sql') ?: [];
        if ($files === []) {
            return null;
        }
        sort($files);
        return $files[count($files) - 1];
    }

    public static function backupSize(string $file): int
    {
        $size = filesize($file);
        return $size === false ? 0 : $size;
    }
}
