<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;

/**
 * DisclosureService — disclosure-pressure statements (C-09, BR-05).
 * Answers are review-required statements only; no automated decision.
 * Schema requires exactly one owner (complaint OR register report, ADR-0012),
 * so the statement is attached via an existing record reference.
 */
final class DisclosureService
{
    private const ANSWER_MAP = [
        'yes' => 'yes',
        'no'  => 'no',
        'na'  => null,   // "prefer not to answer" is stored as unanswered (NULL)
    ];

    /** @param array<string,mixed> $input */
    public static function create(array $input, ?int $userId): int
    {
        $ref = trim((string) ($input['related_ref'] ?? ''));
        if ($ref === '') {
            throw new AppException('val.disclosure.owner_required');
        }
        $complaint = Database::one('SELECT id FROM complaints WHERE reference = ?', [$ref]);
        $report = $complaint === null
            ? Database::one('SELECT id FROM register_reports WHERE reference = ?', [$ref])
            : null;
        // W-17: disclosure linking requires the tracking secret of the record
        $hit = TokenService::verify($ref, (string) ($input['related_secret'] ?? ''));
        $hitOk = $hit !== null
            && (($complaint !== null && $hit['entity_type'] === 'complaint'
                    && (int) $hit['entity_id'] === (int) $complaint['id'])
                || ($report !== null && $hit['entity_type'] === 'register_report'
                    && (int) $hit['entity_id'] === (int) $report['id']));
        if ($complaint === null && $report === null || !$hitOk) {
            throw new AppException('val.record.not_found');
        }

        $answers = [];
        foreach ([1, 2, 3, 4, 5] as $i) {
            $answers[$i] = self::ANSWER_MAP[(string) ($input['q' . $i] ?? 'na')] ?? null;
        }

        $disclosureId = Database::transaction(static function () use ($complaint, $report, $answers, $input): int {
            Database::run(
                'INSERT INTO identity_disclosure_reports
                   (complaint_id, register_report_id, q_asked_full_name, q_asked_phone,
                    q_asked_other_info, q_felt_pressured, q_refused_without, explanation)
                 VALUES (?,?,?,?,?,?,?,?)',
                [
                    $complaint !== null ? (int) $complaint['id'] : null,
                    $report !== null ? (int) $report['id'] : null,
                    $answers[1], $answers[2], $answers[3], $answers[4], $answers[5],
                    ($input['explanation'] ?? '') !== '' ? (string) $input['explanation'] : null,
                ]
            );
            return Database::lastId();   // W-27: log the DISCLOSURE id, not the owner id
        });
        Logger::audit($userId, 'disclosure.create', 'identity_disclosure_report', $disclosureId, []);
        return $disclosureId;
    }

    /** Administrative review marks the statement reviewed (A-08). */
    public static function markReviewed(int $id, int $reviewerId, ?string $note): void
    {
        $row = Database::one(
            'SELECT d.status, c.citizen_user_id AS complaint_user_id, rr.reporter_user_id AS report_user_id
             FROM identity_disclosure_reports d
             LEFT JOIN complaints c ON c.id = d.complaint_id
             LEFT JOIN register_reports rr ON rr.id = d.register_report_id
             WHERE d.id = ?',
            [$id]
        );
        if ($row === null || $row['status'] !== 'SUBMITTED') {
            throw new AppException('val.in');
        }
        // W-26: conditional update — a concurrent reviewer cannot double-write
        $n = Database::run(
            'UPDATE identity_disclosure_reports SET status = \'REVIEWED\', reviewed_by = ?, review_note = ?
             WHERE id = ? AND status = \'SUBMITTED\'',
            [$reviewerId, $note !== '' ? $note : null, $id]
        )->rowCount();
        if ($n !== 1) {
            throw new AppException('val.in');
        }
        // Notify the submitter when their linked record has an account holder.
        $ownerUid = null;
        if ($row['complaint_user_id'] !== null && (int) $row['complaint_user_id'] > 0) {
            $ownerUid = (int) $row['complaint_user_id'];
        } elseif ($row['report_user_id'] !== null && (int) $row['report_user_id'] > 0) {
            $ownerUid = (int) $row['report_user_id'];
        }
        if ($ownerUid !== null) {
            NotificationService::notify($ownerUid, 'status_change', ['status' => 'REVIEWED']);
        }
        Logger::audit($reviewerId, 'disclosure.review', 'identity_disclosure_report', $id, []);
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM identity_disclosure_reports WHERE id = ?', [$id]);
    }
}
