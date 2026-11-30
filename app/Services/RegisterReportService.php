<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;
use App\Core\ValidationException;

/**
 * RegisterReportService — register-availability statements (C-05, BR-03/04)
 * and the institutional verification lifecycle (M-10).
 */
final class RegisterReportService
{
    private const STATEMENTS = ['NO_ACCESS', 'ACCESS_WANTS_SUBMIT', 'ACCESS_WANTS_ANOTHER',
        'EXISTING_WANTS_ADDITIONAL', 'PRESSURED_FOR_INFO', 'OTHER'];

    /** @param array<string,mixed> $input */
    public static function create(array $input, array $files, ?int $userId): array
    {
        $errors = \App\Core\Validator::make($input, [
            'administration_name' => 'required|max:200',
            'statement_type' => 'required|in:' . implode(',', self::STATEMENTS),
            'reported_availability' => 'required|in:AVAILABLE,UNAVAILABLE,NOT_STATED',
            'reason' => 'max:200',
            'explanation' => 'max:5000',
            'incident_location' => 'max:200',
            'occurred_on' => 'date',
        ]);
        if ($errors !== []) {
            throw new ValidationException($errors, $input);
        }
        $isAnonymous = ($input['anonymity'] ?? 'anonymous') === 'anonymous';
        $contactName = $isAnonymous ? null : ($input['contact_name'] ?? null);
        $contactPhone = $isAnonymous ? null : ($input['contact_phone'] ?? null);
        if (!$isAnonymous && $userId === null && ($contactName === null || trim((string) $contactName) === '')) {
            throw new AppException('val.anonymity.missing');
        }

        // W-16: validate attachments BEFORE any write, like the complaint path
        $rawFiles = $files['attachments'] ?? null;
        $planned = [];
        if (is_array($rawFiles) && ($rawFiles['error'] ?? null) !== null) {
            $planned = UploadService::plan($rawFiles, 'register_report', $isAnonymous);
        }

        [$recordId, $reference, $secret] = Database::transaction(static function () use ($input, $isAnonymous, $userId, $contactName, $contactPhone, $planned): array {
            $reference = ReferenceService::next();   // W-04: inside the transaction
            Database::run(
                'INSERT INTO register_reports (reference, is_anonymous, reporter_user_id, contact_full_name,
                   contact_phone, administration_name, statement_type, reported_availability,
                   occurred_on, occurred_time, incident_location, reason, explanation, wilaya_id, commune_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $reference, $isAnonymous ? 1 : 0, $isAnonymous ? null : $userId,
                    $contactName, $contactPhone,
                    (string) $input['administration_name'], (string) $input['statement_type'],
                    (string) $input['reported_availability'],
                    ($input['occurred_on'] ?? '') !== '' ? (string) $input['occurred_on'] : null,
                    ($input['occurred_time'] ?? '') !== '' ? (string) $input['occurred_time'] : null,
                    $input['incident_location'] ?? null,
                    $input['reason'] ?? null,
                    $input['explanation'] ?? null,
                    ($input['wilaya'] ?? '') !== '' ? (int) $input['wilaya'] : null,
                    ($input['commune'] ?? '') !== '' ? (int) $input['commune'] : null,
                ]
            );
            $id = Database::lastId();
            Database::run(
                'INSERT INTO register_report_status_history (register_report_id, from_status, to_status, actor_user_id)
                 VALUES (?, NULL, \'REPORTED\', ?)',
                [$id, $userId]
            );
            $sec = TokenService::issue('register_report', $id, $reference);   // joins the transaction
            if ($planned !== []) {
                UploadService::storePlanned($planned, 'register_report', $id, $userId);
            }
            return [$id, $reference, $sec];
        });

        Logger::audit($userId, 'register_report.create', 'register_report', $recordId,
            ['reference' => $reference], !$isAnonymous);   // W-06: no client fingerprint when anonymous
        return ['reference' => $reference, 'secret' => $secret, 'id' => $recordId];
    }

    /** Start institutional verification (M-10). */
    public static function startVerification(int $reportId, int $verifierId): void
    {
        $row = Database::one(
            'SELECT verification_status, reporter_user_id FROM register_reports WHERE id = ?', [$reportId]
        );
        if ($row === null || $row['verification_status'] !== 'REPORTED') {
            throw new AppException('val.in');
        }
        $reporterId = $row['reporter_user_id'] !== null ? (int) $row['reporter_user_id'] : null;
        Database::transaction(static function () use ($reportId, $verifierId, $row): void {
            // W-26: conditional update defeats concurrent verification starts
            $n = Database::run(
                'UPDATE register_reports SET verification_status = \'UNDER_VERIFICATION\'
                 WHERE id = ? AND verification_status = \'REPORTED\'',
                [$reportId]
            )->rowCount();
            if ($n !== 1) {
                throw new AppException('val.in');
            }
            Database::run(
                'INSERT INTO register_report_status_history (register_report_id, from_status, to_status, actor_user_id)
                 VALUES (?, \'REPORTED\', \'UNDER_VERIFICATION\', ?)',
                [$reportId, $verifierId]
            );
            Database::run(
                'INSERT INTO register_report_verifications (register_report_id, verifier_user_id, previous_status, new_status)
                 VALUES (?,?,?,?)',
                [$reportId, $verifierId, (string) $row['verification_status'], 'UNDER_VERIFICATION']
            );
        });
        if ($reporterId !== null && $reporterId > 0) {
            NotificationService::notify($reporterId, 'status_change', ['status' => 'UNDER_VERIFICATION']);
        }
        Logger::audit($verifierId, 'register_report.verification.start', 'register_report', $reportId, []);
    }

    /** Record the verified outcome (BR-04): VERIFIED requires a value. */
    public static function setOutcome(int $reportId, int $verifierId, string $status,
                                      ?string $availability, ?string $note): void
    {
        if (!in_array($status, ['VERIFIED', 'UNCONFIRMED'], true)) {
            throw new AppException('val.in');
        }
        $row = Database::one(
            'SELECT verification_status FROM register_reports WHERE id = ?', [$reportId]
        );
        if ($row === null || $row['verification_status'] !== 'UNDER_VERIFICATION') {
            throw new AppException('val.in');
        }
        if ($status === 'VERIFIED') {
            if (!in_array($availability, ['AVAILABLE', 'UNAVAILABLE'], true)) {
                throw new AppException('val.in');
            }
        } else {
            $availability = null;
        }
        Database::transaction(static function () use ($reportId, $verifierId, $status, $availability, $note, $row): void {
            Database::run(
                'UPDATE register_reports SET verification_status = ?, verified_availability = ? WHERE id = ?',
                [$status, $availability, $reportId]
            );
            Database::run(
                'INSERT INTO register_report_status_history (register_report_id, from_status, to_status, actor_user_id, note)
                 VALUES (?, ?, ?, ?, ?)',
                [$reportId, (string) $row['verification_status'], $status, $verifierId, $note]
            );
            Database::run(
                'INSERT INTO register_report_verifications (register_report_id, verifier_user_id, previous_status, new_status, verified_availability, note)
                 VALUES (?,?,?,?,?,?)',
                [$reportId, $verifierId, (string) $row['verification_status'], $status, $availability, $note]
            );
        });
        Logger::audit($verifierId, 'register_report.verification.outcome', 'register_report', $reportId,
            ['status' => $status, 'availability' => $availability]);
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM register_reports WHERE id = ?', [$id]);
    }
}
