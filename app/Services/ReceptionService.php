<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;
use App\Core\ValidationException;

/**
 * ReceptionService — reception requests (C-06) and appointment decisions
 * (M-06, BR-11: append-only after confirmation; B3 free-form until defined).
 */
final class ReceptionService
{
    /** @param array<string,mixed> $input */
    public static function create(array $input, ?int $userId): array
    {
        $errors = \App\Core\Validator::make($input, [
            'subject' => 'required|max:200',
            'description' => 'max:5000',
            'preferred_hint' => 'max:100',
            'contact_name' => 'max:120',
            'contact_phone' => 'max:30',
            'contact_email' => 'email|max:190',
            'reception_mode' => 'in:general,linked',
            'linked_ref' => 'ref',
        ]);
        if ($errors !== []) {
            throw new ValidationException($errors, $input);
        }
        $mode = (string) ($input['reception_mode'] ?? 'general');
        if ($mode === 'linked') {
            $linkedErrors = [];
            if (($input['linked_ref'] ?? '') === '') {
                $linkedErrors[] = ['field' => 'linked_ref', 'key' => 'val.required'];
            }
            if (($input['linked_secret'] ?? '') === '') {
                $linkedErrors[] = ['field' => 'linked_secret', 'key' => 'val.required'];
            }
            if ($linkedErrors !== []) {
                throw new ValidationException($linkedErrors, $input);
            }
        }
        $contactName = ($input['contact_name'] ?? '') !== '' ? (string) $input['contact_name'] : null;
        if ($userId === null && $contactName === null) {
            throw new AppException('val.anonymity.missing');
        }
        $linkedId = null;
        $ref = (string) ($input['linked_ref'] ?? '');
        if ($ref !== '') {
            $parent = Database::one('SELECT id FROM complaints WHERE reference = ?', [$ref]);
            // W-17: the tracking secret is required alongside the reference
            $hit = TokenService::verify($ref, (string) ($input['linked_secret'] ?? ''));
            if ($parent === null
                || $hit === null
                || $hit['entity_type'] !== 'complaint'
                || (int) $hit['entity_id'] !== (int) $parent['id']) {
                throw new AppException('val.complaint.parent_missing');
            }
            $linkedId = (int) $parent['id'];
        }

        [$recordId, $reference, $secret] = Database::transaction(static function () use ($input, $userId, $contactName, $linkedId): array {
            $reference = ReferenceService::next();   // W-04: inside the transaction
            Database::run(
                'INSERT INTO reception_requests (reference, requester_user_id, contact_full_name, contact_phone,
                   contact_email, subject, description, preferred_hint, linked_complaint_id)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [
                    $reference, $userId, $contactName,
                    ($input['contact_phone'] ?? '') !== '' ? (string) $input['contact_phone'] : null,
                    ($input['contact_email'] ?? '') !== '' ? (string) $input['contact_email'] : null,
                    (string) $input['subject'],
                    ($input['description'] ?? '') !== '' ? (string) $input['description'] : null,
                    ($input['preferred_hint'] ?? '') !== '' ? (string) $input['preferred_hint'] : null,
                    $linkedId,
                ]
            );
            $id = Database::lastId();
            Database::run(
                'INSERT INTO reception_request_status_history (reception_request_id, from_status, to_status, actor_user_id)
                 VALUES (?, NULL, \'SUBMITTED\', ?)',
                [$id, $userId]
            );
            $sec = TokenService::issue('reception_request', $id, $reference);   // joins the transaction
            return [$id, $reference, $sec];
        });
        Logger::audit($userId, 'reception.create', 'reception_request', $recordId, ['reference' => $reference]);
        return ['reference' => $reference, 'secret' => $secret, 'id' => $recordId];
    }

    /** Mediateur proposes a slot (PROPOSED) — appends a row, never edits (BR-11). */
    public static function propose(int $requestId, int $deciderId, string $scheduledAt, ?string $location): void
    {
        $req = self::requireRequest($requestId, ['SUBMITTED', 'UNDER_REVIEW', 'ACCEPTED', 'PROPOSED_ALTERNATIVE']);
        $dt = self::normalizeDateTime($scheduledAt);
        // W-25: never propose a slot in the past
        if (strtotime($dt) <= time()) {
            throw new ValidationException([['field' => 'scheduled_at', 'key' => 'val.date.past']], ['scheduled_at' => $scheduledAt]);
        }
        $previousId = Database::val(
            'SELECT id FROM appointments
             WHERE reception_request_id = ? AND status = \'PROPOSED\'
             ORDER BY id DESC LIMIT 1',
            [$requestId]
        );
        Database::transaction(static function () use ($requestId, $dt, $location, $deciderId, $req, $previousId): void {
            $reschedulesOf = null;
            if ($previousId !== null) {
                $reschedulesOf = (int) $previousId;
                Database::run(
                    'UPDATE appointments SET status = \'RESCHEDULED\' WHERE id = ? AND status = \'PROPOSED\'',
                    [$reschedulesOf]
                );
            }
            Database::run(
                'INSERT INTO appointments (reception_request_id, scheduled_at, location, status, decided_by, reschedules_of_id)
                 VALUES (?,?,?, \'PROPOSED\', ?, ?)',
                [$requestId, $dt, $location, $deciderId, $reschedulesOf]
            );
            self::transition($requestId, (string) $req['status'], 'PROPOSED_ALTERNATIVE', $deciderId);
        });
        // W-25: the citizen learns about the proposal immediately
        NotificationService::notifyRequester($requestId, 'appointment_proposed', ['at' => $dt]);
        Logger::audit($deciderId, 'appointment.propose', 'reception_request', $requestId, ['at' => $dt]);
    }

    public static function confirm(int $requestId, int $appointmentId, int $deciderId): void
    {
        $appt = Database::one('SELECT id, status FROM appointments WHERE id = ? AND reception_request_id = ?',
            [$appointmentId, $requestId]);
        if ($appt === null || !in_array($appt['status'], ['PROPOSED', 'RESCHEDULED'], true)) {
            throw new AppException('val.in');
        }
        $req = self::requireRequest($requestId, ['SUBMITTED', 'UNDER_REVIEW', 'ACCEPTED', 'PROPOSED_ALTERNATIVE']);
        Database::transaction(static function () use ($requestId, $appointmentId, $deciderId, $req): void {
            Database::run('UPDATE appointments SET status = \'CONFIRMED\' WHERE id = ?', [$appointmentId]);
            self::transition($requestId, (string) $req['status'], 'CONFIRMED', $deciderId);
        });
        NotificationService::notifyRequester($requestId, 'appointment', ['state' => 'CONFIRMED']);
        Logger::audit($deciderId, 'appointment.confirm', 'reception_request', $requestId, []);
    }

    public static function complete(int $requestId, int $appointmentId, int $deciderId): void
    {
        $appt = Database::one('SELECT id, status FROM appointments WHERE id = ? AND reception_request_id = ?',
            [$appointmentId, $requestId]);
        if ($appt === null || $appt['status'] !== 'CONFIRMED') {
            throw new AppException('val.in');
        }
        $req = self::requireRequest($requestId, ['CONFIRMED', 'SCHEDULED']);
        Database::transaction(static function () use ($requestId, $appointmentId, $deciderId, $req): void {
            Database::run('UPDATE appointments SET status = \'COMPLETED\' WHERE id = ?', [$appointmentId]);
            self::transition($requestId, (string) $req['status'], 'COMPLETED', $deciderId);
        });
        NotificationService::notifyRequester($requestId, 'appointment', ['state' => 'COMPLETED']);
        Logger::audit($deciderId, 'appointment.complete', 'reception_request', $requestId, []);
    }

    public static function cancel(int $requestId, int $deciderId, string $note): void
    {
        $req = self::requireRequest($requestId, ['SUBMITTED', 'UNDER_REVIEW', 'ACCEPTED',
            'PROPOSED_ALTERNATIVE', 'SCHEDULED', 'CONFIRMED']);
        Database::transaction(static function () use ($requestId, $deciderId, $note, $req): void {
            Database::run(
                'UPDATE appointments SET status = \'CANCELLED\'
                 WHERE reception_request_id = ? AND status IN (\'PROPOSED\',\'RESCHEDULED\',\'CONFIRMED\')',
                [$requestId]
            );
            Database::run(
                'UPDATE reception_requests SET status = \'CANCELLED\', decision_note = ? WHERE id = ?',
                [$note !== '' ? $note : null, $requestId]
            );
            self::transition($requestId, (string) $req['status'], 'CANCELLED', $deciderId);
        });
        NotificationService::notifyRequester($requestId, 'appointment', ['state' => 'CANCELLED']);
        Logger::audit($deciderId, 'appointment.cancel', 'reception_request', $requestId, []);
    }

    private static function requireRequest(int $id, array $states): array
    {
        $req = Database::one('SELECT id, status FROM reception_requests WHERE id = ?', [$id]);
        if ($req === null || !in_array($req['status'], $states, true)) {
            throw new AppException('val.in');
        }
        return $req;
    }

    private static function transition(int $requestId, string $from, string $to, ?int $actor): void
    {
        Database::run(
            'UPDATE reception_requests SET status = ? WHERE id = ?',
            [$to, $requestId]
        );
        Database::run(
            'INSERT INTO reception_request_status_history (reception_request_id, from_status, to_status, actor_user_id)
             VALUES (?,?,?,?)',
            [$requestId, $from, $to, $actor]
        );
    }

    private static function normalizeDateTime(string $value): string
    {
        // accepts HTML datetime-local (Y-m-d\TH:i) or Y-m-d H:i(:s)
        $v = str_replace('T', ' ', $value);
        $t = strtotime($v);
        if ($t === false) {
            throw new AppException('val.appointment.required');
        }
        return date('Y-m-d H:i:s', $t);
    }
}
