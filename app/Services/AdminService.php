<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Rbac;

/**
 * AdminService — intake operations (A-01..A-08): receive, start review,
 * start verification, internal notes, disclosure queue review.
 * Status transitions always write history rows (Table 14).
 */
final class AdminService
{
    public static function receiveComplaint(int $id, int $actor): void
    {
        self::transitionComplaint($id, 'RECEIVED', $actor, 'intake reception');
    }

    public static function startReview(int $id, int $actor): void
    {
        self::transitionComplaint($id, 'UNDER_REVIEW', $actor, 'review started');
    }

    /** @param array<string,mixed> $record current row */
    private static function transitionComplaint(int $id, string $to, int $actor, string $note): void
    {
        $row = Database::one('SELECT status FROM complaints WHERE id = ?', [$id]);
        if ($row === null) {
            throw new AppException('val.record.not_found');
        }
        $from = (string) $row['status'];
        $allowed = [
            'RECEIVED'     => ['SUBMITTED'],
            'UNDER_REVIEW' => ['RECEIVED', 'SUBMITTED', 'NEEDS_INFORMATION'],
        ][$to] ?? [];
        if (!in_array($from, $allowed, true)) {
            throw new AppException('val.in');
        }
        Database::transaction(static function () use ($id, $from, $to, $actor, $note): void {
            // Starting a review from NEEDS_INFORMATION supersedes any pending
            // request for more information (BR-04 style cancellation).
            if ($to === 'UNDER_REVIEW' && $from === 'NEEDS_INFORMATION') {
                Database::run(
                    "UPDATE information_requests SET status = 'CANCELLED', cancel_reason = 'review started'
                     WHERE complaint_id = ? AND status = 'OPEN'",
                    [$id]
                );
            }
            // W-26: conditional update defeats concurrent transitions
            $n = Database::run('UPDATE complaints SET status = ? WHERE id = ? AND status = ?', [$to, $id, $from])->rowCount();
            if ($n !== 1) {
                throw new AppException('val.in');
            }
            Database::run(
                'INSERT INTO complaint_status_history (complaint_id, from_status, to_status, actor_user_id, note)
                 VALUES (?,?,?,?,?)',
                [$id, $from, $to, $actor, $note]
            );
        });
        NotificationService::notifyComplaintCitizen($id, 'status_change', ['status' => $to]);
        Logger::audit($actor, 'complaint.status.update', 'complaint', $id, ['from' => $from, 'to' => $to]);
    }

    public static function saveInternalNote(string $entityType, int $id, int $actor, string $note): void
    {
        $table = match ($entityType) {
            'complaint' => 'complaints',
            'register_report' => 'register_reports',
            'reception_request' => 'reception_requests',
            default => throw new AppException('val.in'),
        };
        if (Database::val("SELECT 1 FROM {$table} WHERE id = ?", [$id]) === null) {
            throw new AppException('val.record.not_found');
        }
        Database::run("UPDATE {$table} SET internal_notes = ? WHERE id = ?", [$note, $id]);
        Logger::audit($actor, $entityType . '.note.update', $entityType, $id, []);
    }

    /** Public lists with combined filters (A-02, SEC-02 prepared statements). */
    public static function complaintList(array $f, int $perPage = 25, int $page = 1): array
    {
        $where = [];
        $params = [];
        foreach ([
            ['status', 'c.status = ?', 'string'],
            ['type', 't.code = ?', 'string'],
            ['category', 'cat.id = ?', 'int'],
            ['commune', 'co.id = ?', 'int'],
        ] as [$key, $cond, $cast]) {
            $v = $f[$key] ?? '';
            if ($v !== '' && $v !== null) {
                $where[] = $cond;
                $params[] = $cast === 'int' ? (int) $v : (string) $v;
            }
        }
        if (($f['ref'] ?? '') !== '') {
            $where[] = 'c.reference = ?';
            $params[] = strtoupper(trim((string) $f['ref']));
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = '(c.description LIKE ? OR c.incident_location LIKE ?)';
            $kw = '%' . str_replace(['%', '_'], ['\\%', '\\_'], (string) $f['q']) . '%';
            $params[] = $kw;
            $params[] = $kw;
        }
        if (($f['from'] ?? '') !== '') {
            $where[] = 'c.created_at >= ?';
            $params[] = (string) $f['from'] . ' 00:00:00';
        }
        if (($f['to'] ?? '') !== '') {
            $where[] = 'c.created_at <= ?';
            $params[] = (string) $f['to'] . ' 23:59:59';
        }
        $whereSql = $where === [] ? '' : ('WHERE ' . implode(' AND ', $where));
        $offset = max(0, ($page - 1) * $perPage);

        $rows = Database::all(
            "SELECT c.id, c.reference, c.is_anonymous, c.status, c.created_at,
                    t.code AS type_code, cat.label_ar AS category_ar, cat.label_fr AS category_fr,
                    co.name_ar AS commune_ar, co.name_fr AS commune_fr
             FROM complaints c
             JOIN complaint_types t ON t.id = c.type_id
             JOIN complaint_categories cat ON cat.id = c.category_id
             LEFT JOIN administrative_locations co ON co.id = c.commune_id
             {$whereSql}
             ORDER BY c.created_at DESC, c.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        $total = (int) (Database::val(
            "SELECT COUNT(*) FROM complaints c
             JOIN complaint_types t ON t.id = c.type_id
             JOIN complaint_categories cat ON cat.id = c.category_id
             LEFT JOIN administrative_locations co ON co.id = c.commune_id
             {$whereSql}",
            $params
        ) ?? 0);
        return ['rows' => $rows, 'total' => $total, 'pages' => (int) ceil($total / $perPage)];
    }

    /** Intake dashboard counters (A-01) — real aggregates only. */
    public static function dashboardStats(): array
    {
        return [
            'complaints' => (int) (Database::val(
                "SELECT COUNT(*) FROM complaints WHERE status IN ('SUBMITTED','RECEIVED')") ?? 0),
            'reports' => (int) (Database::val(
                "SELECT COUNT(*) FROM register_reports WHERE verification_status = 'REPORTED'") ?? 0),
            'receptions' => (int) (Database::val(
                "SELECT COUNT(*) FROM reception_requests WHERE status = 'SUBMITTED'") ?? 0),
            'disclosures' => (int) (Database::val(
                "SELECT COUNT(*) FROM identity_disclosure_reports WHERE status = 'SUBMITTED'") ?? 0),
        ];
    }

    public static function detail(int $id): array
    {
        $record = Database::one(
            'SELECT c.*, t.code AS type_code, cat.label_ar AS category_ar, cat.label_fr AS category_fr,
                    w.name_ar AS wilaya_ar, co.name_ar AS commune_ar, w.name_fr AS wilaya_fr, co.name_fr AS commune_fr
             FROM complaints c
             JOIN complaint_types t ON t.id = c.type_id
             JOIN complaint_categories cat ON cat.id = c.category_id
             LEFT JOIN administrative_locations w ON w.id = c.wilaya_id
             LEFT JOIN administrative_locations co ON co.id = c.commune_id
             WHERE c.id = ?',
            [$id]
        );
        if ($record === null) {
            throw new AppException('val.record.not_found');
        }
        $record['attachments'] = Database::all(
            'SELECT id, original_name, mime, size_bytes, created_at FROM attachments
             WHERE complaint_id = ? AND deleted_at IS NULL ORDER BY id',
            [$id]
        );
        $record['history'] = ComplaintService::history($id);
        $record['responses'] = Database::all(
            'SELECT r.*, u.full_name AS author_name FROM complaint_responses r
             LEFT JOIN users u ON u.id = r.author_user_id
             WHERE r.complaint_id = ? ORDER BY r.created_at, r.id',
            [$id]
        );
        $record['information_requests'] = Database::all(
            'SELECT * FROM information_requests WHERE complaint_id = ? ORDER BY id DESC',
            [$id]
        );
        return $record;
    }

    /** Report list (A-05) with verification state. */
    public static function reportList(): array
    {
        return Database::all(
            'SELECT r.*, u.email AS reporter_email FROM register_reports r
             LEFT JOIN users u ON u.id = r.reporter_user_id
             ORDER BY CASE r.verification_status WHEN \'REPORTED\' THEN 1 WHEN \'UNDER_VERIFICATION\' THEN 2 WHEN \'VERIFIED\' THEN 3 WHEN \'UNCONFIRMED\' THEN 4 ELSE 99 END,
                      r.created_at DESC'
        );
    }

    public static function receptionList(): array
    {
        return Database::all(
            'SELECT q.*, u.email AS requester_email FROM reception_requests q
             LEFT JOIN users u ON u.id = q.requester_user_id
             ORDER BY CASE q.status WHEN \'SUBMITTED\' THEN 1 WHEN \'UNDER_REVIEW\' THEN 2 WHEN \'ACCEPTED\' THEN 3 ELSE 99 END, q.created_at DESC'
        );
    }

    public static function disclosureQueue(): array
    {
        return Database::all(
            'SELECT d.id, d.status, d.created_at, d.complaint_id, d.register_report_id,
                    d.q_asked_full_name, d.q_asked_phone, d.q_asked_other_info, d.q_felt_pressured, d.q_refused_without,
                    c.reference AS complaint_ref, rr.reference AS report_ref
             FROM identity_disclosure_reports d
             LEFT JOIN complaints c ON c.id = d.complaint_id
             LEFT JOIN register_reports rr ON rr.id = d.register_report_id
             ORDER BY CASE d.status WHEN \'SUBMITTED\' THEN 1 WHEN \'UNDER_REVIEW\' THEN 2 WHEN \'REVIEWED\' THEN 3 ELSE 99 END, d.created_at DESC'
        );
    }
}
