<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;
use App\Core\ValidationException;

/**
 * MediateurService — oversight decisions (M-02..M-09): accept/reject,
 * official responses, information requests, closure, archive listing.
 * The mediateur holds both administration and mediateur spaces (D4).
 */
final class MediateurService
{
    /** M-03: accept processing (RECEIVED/SUBMITTED -> UNDER_REVIEW). */
    public static function accept(int $id, int $actor): void
    {
        AdminService::startReview($id, $actor);
    }

    /** M-03: rejection with a mandatory reasoned decision (BR-06). */
    public static function reject(int $id, int $actor, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new ValidationException([['field' => 'reject_reason', 'key' => 'val.reject_reason_required']], ['reject_reason' => $reason]);
        }
        $row = Database::one('SELECT status FROM complaints WHERE id = ?', [$id]);
        if ($row === null) {
            throw new AppException('val.record.not_found');
        }
        $from = (string) $row['status'];
        // W-10: a closed/rejected case cannot be re-rejected; new cases may be
        if (!in_array($from, ['SUBMITTED', 'RECEIVED', 'UNDER_REVIEW', 'NEEDS_INFORMATION'], true)) {
            throw new AppException('val.in');
        }
        Database::transaction(static function () use ($id, $from, $actor, $reason): void {
            // W-26: conditional update defeats concurrent transitions
            $n = Database::run('UPDATE complaints SET status = \'REJECTED\' WHERE id = ? AND status = ?', [$id, $from])->rowCount();
            if ($n !== 1) {
                throw new AppException('val.in');
            }
            // rejecting the case cancels its open information requests
            Database::run(
                'UPDATE information_requests SET status = \'CANCELLED\', cancel_reason = \'case rejected\'
                 WHERE complaint_id = ? AND status = \'OPEN\'',
                [$id]
            );
            Database::run(
                'INSERT INTO complaint_status_history (complaint_id, from_status, to_status, actor_user_id, note)
                 VALUES (?, ?, \'REJECTED\', ?, ?)',
                [$id, $from, $actor, $reason]
            );
            Database::run(
                'INSERT INTO complaint_responses (complaint_id, author_user_id, body, visibility, is_official)
                 VALUES (?, ?, ?, \'CITIZEN\', 1)',
                [$id, $actor, $reason]
            );
        });
        NotificationService::notifyComplaintCitizen($id, 'status_change', ['status' => 'REJECTED']);
        Logger::audit($actor, 'complaint.reject', 'complaint', $id, []);
    }

    /** M-05: official response, citizen-visible or internal-only. */
    public static function respond(int $id, int $actor, string $body, string $visibility): void
    {
        $body = trim($body);
        if ($body === '') {
            throw new ValidationException([['field' => 'body', 'key' => 'val.required']], ['body' => $body]);
        }
        $vis = $visibility === 'INTERNAL' ? 'INTERNAL' : 'CITIZEN';
        $row = Database::one('SELECT status, citizen_user_id FROM complaints WHERE id = ?', [$id]);
        if ($row === null) {
            throw new AppException('val.record.not_found');
        }
        $from = (string) $row['status'];
        // W-10: closed/rejected complaints must not be reopened by a reply
        if (!in_array($from, ['RECEIVED', 'UNDER_REVIEW', 'NEEDS_INFORMATION', 'RESPONSE_SENT'], true)) {
            throw new AppException('val.in');
        }
        Database::transaction(static function () use ($id, $from, $actor, $body, $vis): void {
            Database::run(
                'INSERT INTO complaint_responses (complaint_id, author_user_id, body, visibility, is_official)
                 VALUES (?, ?, ?, ?, 1)',
                [$id, $actor, $body, $vis]
            );
            $responseId = Database::lastId();
            if ($vis === 'CITIZEN') {
                // An official answer closes any pending information request.
                if ($from === 'NEEDS_INFORMATION') {
                    Database::run(
                        "UPDATE information_requests SET status = 'CANCELLED', cancel_reason = 'response sent'
                         WHERE complaint_id = ? AND status = 'OPEN'",
                        [$id]
                    );
                }
                // W-26: conditional update defeats concurrent transitions
                $n = Database::run('UPDATE complaints SET status = \'RESPONSE_SENT\' WHERE id = ? AND status = ?', [$id, $from])->rowCount();
                if ($n !== 1) {
                    throw new AppException('val.in');
                }
                Database::run(
                    'INSERT INTO complaint_status_history (complaint_id, from_status, to_status, actor_user_id, note)
                     VALUES (?, ?, \'RESPONSE_SENT\', ?, NULL)',
                    [$id, $from, $actor]
                );
            }
        });
        if ($vis === 'CITIZEN') {
            NotificationService::notifyComplaintCitizen($id, 'reply', ['complaint_id' => $id]);
        }
        Logger::audit($actor, 'complaint.respond', 'complaint', $id, ['visibility' => $vis]);
    }

    /** M-04: request additional information (complaint -> NEEDS_INFORMATION). */
    public static function requestInfo(int $id, int $actor, string $message, ?string $deadline): void
    {
        $message = trim($message);
        if ($message === '') {
            throw new ValidationException([['field' => 'message', 'key' => 'val.required']], ['message' => $message]);
        }
        $row = Database::one('SELECT status FROM complaints WHERE id = ?', [$id]);
        if ($row === null) {
            throw new AppException('val.record.not_found');
        }
        // W-10: information requests apply only to cases under examination
        if (!in_array((string) $row['status'], ['RECEIVED', 'UNDER_REVIEW'], true)) {
            throw new AppException('val.in');
        }
        $from = (string) $row['status'];
        Database::transaction(static function () use ($id, $from, $actor, $message, $deadline): void {
            Database::run(
                'INSERT INTO information_requests (complaint_id, requested_by, message, deadline) VALUES (?,?,?,?)',
                [$id, $actor, $message, $deadline !== '' ? $deadline : null]
            );
            $n = Database::run('UPDATE complaints SET status = \'NEEDS_INFORMATION\' WHERE id = ? AND status = ?', [$id, $from])->rowCount();
            if ($n !== 1) {
                throw new AppException('val.in');
            }
            Database::run(
                'INSERT INTO complaint_status_history (complaint_id, from_status, to_status, actor_user_id, note)
                 VALUES (?, ?, \'NEEDS_INFORMATION\', ?, NULL)',
                [$id, $from, $actor]
            );
        });
        NotificationService::notifyComplaintCitizen($id, 'info_request', ['complaint_id' => $id]);
        Logger::audit($actor, 'info_request.create', 'complaint', $id, []);
    }

    /** M-04: cancel an open information request with a reason. */
    public static function cancelInfoRequest(int $requestId, int $actor, string $reason): void
    {
        $row = Database::one('SELECT id, complaint_id, status FROM information_requests WHERE id = ?', [$requestId]);
        if ($row === null || $row['status'] !== 'OPEN') {
            throw new AppException('val.in');
        }
        Database::transaction(static function () use ($row, $actor, $reason): void {
            Database::run(
                'UPDATE information_requests SET status = \'CANCELLED\', cancel_reason = ? WHERE id = ?',
                [$reason !== '' ? $reason : null, (int) $row['id']]
            );
            $c = Database::one('SELECT status FROM complaints WHERE id = ?', [(int) $row['complaint_id']]);
            if ($c !== null && $c['status'] === 'NEEDS_INFORMATION') {
                Database::run('UPDATE complaints SET status = \'UNDER_REVIEW\' WHERE id = ?', [(int) $row['complaint_id']]);
                Database::run(
                    'INSERT INTO complaint_status_history (complaint_id, from_status, to_status, actor_user_id, note)
                     VALUES (?, \'NEEDS_INFORMATION\', \'UNDER_REVIEW\', ?, ?)',
                    [(int) $row['complaint_id'], $actor, 'information request cancelled']
                );
            }
        });
        // W-28: the citizen is told the pending request was withdrawn.
        NotificationService::notifyComplaintCitizen(
            (int) $row['complaint_id'], 'info_request', ['complaint_id' => (int) $row['complaint_id'], 'state' => 'CANCELLED']
        );
        Logger::audit($actor, 'info_request.cancel', 'information_request', $requestId, []);
    }

    /** M-06: close after the official answer has been sent. */
    public static function close(int $id, int $actor): void
    {
        $row = Database::one('SELECT status FROM complaints WHERE id = ?', [$id]);
        // W-10: closure requires an official citizen-visible answer to exist
        if ($row === null || $row['status'] !== 'RESPONSE_SENT') {
            throw new AppException('val.in');
        }
        $from = (string) $row['status'];
        Database::transaction(static function () use ($id, $from, $actor): void {
            $n = Database::run('UPDATE complaints SET status = \'CLOSED\' WHERE id = ? AND status = ?', [$id, $from])->rowCount();
            if ($n !== 1) {
                throw new AppException('val.in');
            }
            Database::run(
                'UPDATE information_requests SET status = \'CANCELLED\', cancel_reason = \'case closed\'
                 WHERE complaint_id = ? AND status = \'OPEN\'',
                [$id]
            );
            Database::run(
                'INSERT INTO complaint_status_history (complaint_id, from_status, to_status, actor_user_id, note)
                 VALUES (?, ?, \'CLOSED\', ?, NULL)',
                [$id, $from, $actor]
            );
        });
        NotificationService::notifyComplaintCitizen($id, 'status_change', ['status' => 'CLOSED']);
        Logger::audit($actor, 'complaint.close', 'complaint', $id, []);
    }

    /** Mediateur dashboard counters (M-01) — real aggregates. */
    public static function dashboardStats(): array
    {
        return [
            'total' => (int) (Database::val('SELECT COUNT(*) FROM complaints') ?? 0),
            'open' => (int) (Database::val(
                "SELECT COUNT(*) FROM complaints WHERE status NOT IN ('CLOSED','REJECTED')") ?? 0),
            'closed' => (int) (Database::val(
                "SELECT COUNT(*) FROM complaints WHERE status IN ('CLOSED','REJECTED')") ?? 0),
            'receptions' => (int) (Database::val(
                "SELECT COUNT(*) FROM reception_requests WHERE status IN ('SUBMITTED','UNDER_REVIEW','ACCEPTED')") ?? 0),
            'openInfo' => (int) (Database::val(
                "SELECT COUNT(*) FROM information_requests WHERE status = 'OPEN'") ?? 0),
        ];
    }

    public static function reviewDetail(int $id): array
    {
        return AdminService::detail($id);
    }

    /** Archive (M-09): closed/rejected records, searchable. */
    public static function archive(string $keyword, string $from, string $to): array
    {
        $where = ["c.status IN ('CLOSED','REJECTED')"];
        $params = [];
        if ($keyword !== '') {
            $where[] = 'c.reference = ?';
            $params[] = strtoupper($keyword);
        }
        if ($from !== '') {
            $where[] = 'c.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to !== '') {
            $where[] = 'c.created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        return Database::all(
            "SELECT c.id, c.reference, c.status, c.created_at, cat.label_ar, cat.label_fr
             FROM complaints c JOIN complaint_categories cat ON cat.id = c.category_id
             WHERE " . implode(' AND ', $where) . " ORDER BY c.created_at DESC LIMIT 200",
            $params
        );
    }

    /** Verification queue (M-10). */
    public static function verificationList(): array
    {
        return Database::all(
            'SELECT r.id, r.reference, r.administration_name, r.statement_type, r.reported_availability,
                    r.verification_status, r.created_at
             FROM register_reports r
             ORDER BY CASE r.verification_status WHEN \'REPORTED\' THEN 1 WHEN \'UNDER_VERIFICATION\' THEN 2 WHEN \'VERIFIED\' THEN 3 WHEN \'UNCONFIRMED\' THEN 4 ELSE 99 END,
                      r.created_at DESC'
        );
    }

    /** Appointment queue with latest appointment per request (M-06). */
    public static function appointmentList(): array
    {
        return Database::all(
            "SELECT q.id, q.reference, q.subject, q.status AS request_status, q.preferred_hint,
                    q.contact_full_name, q.created_at,
                    a.id AS appointment_id, a.scheduled_at, a.location, a.status AS appointment_status
             FROM reception_requests q
             LEFT JOIN appointments a ON a.id = (
                SELECT id FROM appointments WHERE reception_request_id = q.id
                ORDER BY created_at DESC LIMIT 1)
             ORDER BY CASE q.status WHEN 'SUBMITTED' THEN 1 WHEN 'UNDER_REVIEW' THEN 2 WHEN 'ACCEPTED' THEN 3 WHEN 'PROPOSED_ALTERNATIVE' THEN 4 WHEN 'CONFIRMED' THEN 5 WHEN 'SCHEDULED' THEN 6 ELSE 99 END,
                      q.created_at DESC"
        );
    }
}
