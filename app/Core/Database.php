<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Database — single shared PDO connection (CONV-05).
 * Exceptions bubble up; callers wrap user-facing operations in transactions.
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'mysql';
    /** @var \PDOStatement|null Keep the last statement alive for old pdo_pgsql. */
    private static ?\PDOStatement $lastStatement = null;

    /** @param array<string,mixed> $config */
    public static function init(array $config): void
    {
        self::$driver = (string) ($config['driver'] ?? 'mysql');
        if (self::$driver === 'pgsql') {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
                $config['host'],
                $config['port'] ?: '5432',
                $config['name'],
                $config['sslmode'] ?? 'require'
            );
            if (!empty($config['options'])) {
                $dsn .= ";options='" . str_replace(["'", ';'], ["\\'", '\\;'], (string) $config['options']) . "'";
            }
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['name'],
                $config['charset'] ?? 'utf8mb4'
            );
        }
        self::$pdo = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,          // SEC-02: real prepared statements
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    }

    public static function driver(): string
    {
        return self::$driver;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            throw new RuntimeException('Database not initialised');
        }
        return self::$pdo;
    }

    /**
     * Run a callback inside a transaction; roll back on any exception.
     *
     * @template T
     * @param callable():T $fn
     * @return T
     */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            error_log('DB transaction failed: ' . $e->getMessage());
            if ($pdo->inTransaction()) {
                try { $pdo->rollBack(); }
                catch (\Throwable $rb) { error_log('DB rollback failed: ' . $rb->getMessage()); }
            }
            throw $e;
        }
    }

    /** @param array<string,mixed> $params */
    public static function run(string $sql, array $params = []): \PDOStatement
    {
        try {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
        } catch (\PDOException $e) {
            error_log('SQL failed: ' . preg_replace('/\s+/', ' ', $sql) . ' :: ' . $e->getMessage());
            throw $e;
        }
        self::$lastStatement = $stmt;
        return $stmt;
    }

    /** @param array<string,mixed> $params */
    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** @param array<string,mixed> $params */
    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /** @param array<string,mixed> $params */
    public static function val(string $sql, array $params = []): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function lastId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    public static function isAlive(): bool
    {
        try {
            self::pdo()->query('SELECT 1');
            return true;
        } catch (PDOException) {
            return false;
        }
    }
}
