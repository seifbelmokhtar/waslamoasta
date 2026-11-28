<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;

/**
 * NotificationService — platform-internal notifications (D7, NTF-02/03).
 * Payloads carry ids and short labels only (SEC-13).
 */
final class NotificationService
{
    public static function notify(int $userId, string $type, array $payload): void
    {
        try {
            Database::run(
                'INSERT INTO notifications (user_id, type, payload) VALUES (?,?,?)',
                [$userId, mb_substr($type, 0, 50), json_encode($payload, JSON_UNESCAPED_UNICODE) ?: null]
            );
        } catch (\Throwable) {
            Logger::toFile('notif', $type . ' -> user ' . (string) $userId);
        }
    }

    /** Notify the requester behind a reception request (if it has an account). */
    public static function notifyRequester(int $requestId, string $type, array $payload): void
    {
        $uid = Database::val(
            'SELECT requester_user_id FROM reception_requests WHERE id = ?', [$requestId]
        );
        if ($uid !== null && (int) $uid > 0) {
            self::notify((int) $uid, $type, $payload);
        }
    }

    /** Notify a complaint's citizen account holder (if any). */
    public static function notifyComplaintCitizen(int $complaintId, string $type, array $payload): void
    {
        $uid = Database::val(
            'SELECT citizen_user_id FROM complaints WHERE id = ?', [$complaintId]
        );
        if ($uid !== null && (int) $uid > 0) {
            self::notify((int) $uid, $type, $payload);
        }
    }

    public static function forUser(int $userId): array
    {
        return Database::all(
            'SELECT id, type, payload, read_at, created_at FROM notifications
             WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100',
            [$userId]
        );
    }

    public static function unreadCount(int $userId): int
    {
        return (int) (Database::val(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL',
            [$userId]
        ) ?? 0);
    }

    public static function markAllRead(int $userId): void
    {
        Database::run(
            'UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL',
            [$userId]
        );
    }
}
