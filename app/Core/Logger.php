<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Logger — audit trail (SEC-11) + security events (SEC-12).
 * DB-first with file fallback; logging must never break the request.
 * Payloads: ids, statuses, codes only — never record content (SEC-13).
 */
final class Logger
{
    /** @param array<string,mixed> $details */
    public static function audit(?int $actorId, string $action, ?string $entityType = null,
                                 ?int $entityId = null, array $details = [], bool $withClient = true): void
    {
        try {
            Database::run(
                'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, ip, user_agent, details)
                 VALUES (?,?,?,?,?,?,?)',
                [
                    $actorId, mb_substr($action, 0, 100), $entityType, $entityId,
                    $withClient ? Client::ip() : null, $withClient ? Client::userAgent() : null,
                    json_encode($details, JSON_UNESCAPED_UNICODE) ?: null,
                ]
            );
        } catch (\Throwable) {
            self::toFile('audit', $action . ' entity=' . $entityType . ':' . (string) $entityId);
        }
    }

    /** @param array<string,mixed> $details */
    public static function security(string $event, string $severity, array $details = []): void
    {
        try {
            Database::run(
                'INSERT INTO security_logs (event_type, severity, ip, user_id, details) VALUES (?,?,?,?,?)',
                [
                    mb_substr($event, 0, 50), $severity, Client::ipPrefix(),
                    Rbac::userId(),
                    json_encode($details, JSON_UNESCAPED_UNICODE) ?: null,
                ]
            );
        } catch (\Throwable) {
            self::toFile('security', $event . ' ' . $severity);
        }
    }

    public static function toFile(string $channel, string $line): void
    {
        // W-27: one event per line — embedded newlines are flattened
        $line = str_replace(["\r", "\n"], ' ', $line);
        $dir = $GLOBALS['wasla_config']['app']['log_path'] ?? null;
        if (!is_string($dir)) {
            return;
        }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $channel . '.' . $line . "\n";
        @file_put_contents($dir . '/app-' . date('Ymd') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
