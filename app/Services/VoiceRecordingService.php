<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\ValidationException;
use App\Core\Database;
use App\Core\Logger;

/** Secure voice-recording attachment workflow (DIG-03). */
final class VoiceRecordingService
{
    /** @return array{id:int,attachment_id:int} */
    public static function store(array $file, string $entityType, int $entityId, ?int $userId, bool $consent, ?int $duration): array
    {
        if (!$consent) {
            throw new ValidationException([['field' => 'voice', 'key' => 'val.voice.consent']], []);
        }
        $allowed = ['complaint', 'register_report', 'reception_request', 'identity_disclosure_report'];
        if (!in_array($entityType, $allowed, true)) {
            throw new AppException('val.in');
        }
        if ($duration !== null && ($duration < 1 || $duration > 600)) {
            throw new ValidationException([['field' => 'voice', 'key' => 'val.voice.duration']], []);
        }
        $ownerType = $entityType === 'identity_disclosure_report' ? 'complaint' : $entityType;
        if ($entityType === 'identity_disclosure_report') {
            $row = Database::one('SELECT complaint_id FROM identity_disclosure_reports WHERE id=?', [$entityId]);
            $entityId = (int) ($row['complaint_id'] ?? 0);
        }
        $planned = UploadService::plan($file, $ownerType, false);
        if ($planned === []) {
            throw new ValidationException([['field' => 'voice', 'key' => 'val.required']], []);
        }
        $attachmentId = UploadService::storePlanned($planned, $ownerType, $entityId, $userId);
        $existing = Database::one('SELECT id FROM voice_recordings WHERE attachment_id=?', [$attachmentId]);
        if ($existing !== null) {
            return ['id' => (int) $existing['id'], 'attachment_id' => $attachmentId];
        }
        $p = $planned[0];
        Database::run(
            'INSERT INTO voice_recordings
             (entity_type, entity_id, attachment_id, uploaded_by, original_name, stored_name, mime, size_bytes, sha256, duration_seconds, consent_accepted)
             VALUES (?,?,?,?,?,?,?,?,?,?,1)',
            [
                $entityType, $entityId, $attachmentId, $userId,
                (string) $p['original'], (string) basename((string) $p['dest']),
                (string) $p['mime'], (int) $p['size'], hash_file('sha256', (string) $p['tmp']),
                $duration,
            ]
        );
        $id = Database::lastId();
        Logger::audit($userId, 'voice.attach', 'voice_recording', $id);
        return ['id' => $id, 'attachment_id' => $attachmentId];
    }

    public static function listForEntity(string $entityType, int $entityId): array
    {
        return Database::all(
            'SELECT v.*, a.mime, a.size_bytes, a.created_at
             FROM voice_recordings v JOIN attachments a ON a.id=v.attachment_id
             WHERE v.entity_type=? AND v.entity_id=? AND v.deleted_at IS NULL AND a.deleted_at IS NULL
             ORDER BY v.created_at DESC',
            [$entityType, $entityId]
        );
    }
}
