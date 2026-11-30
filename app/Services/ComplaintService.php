<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Rbac;
use App\Core\ValidationException;

/**
 * ComplaintService — submission and reading of complaints / additional
 * concerns / repeated complaints (C-03..C-14, ADR-0005, PR-02).
 */
final class ComplaintService
{
    /**
     * @param array<string,mixed> $input validated request input
     * @return array{reference:string, secret:string, id:int}
     * @throws AppException on validation failure
     */
    public static function create(array $input, array $files, ?int $userId): array
    {
        $errors = \App\Core\Validator::make($input, [
            'type'     => 'required|in:COMPLAINT,ADDITIONAL_CONCERN,REPEATED_COMPLAINT',
            'category' => 'required|int',
            'anonymity' => 'required|in:anonymous,identified',
            'description' => 'required|max:10000',
            'contact_name' => 'max:120',
            'contact_phone' => 'max:30',
            'contact_email' => 'email|max:190',
            'parent_ref' => 'ref',
            'incident_location' => 'max:200',
            'occurred_on' => 'date',
            'parent_secret' => 'max:64',
        ]);
        if ($errors !== []) {
            throw new ValidationException($errors, $input);
        }

        $type = Database::one(
            'SELECT id, code FROM complaint_types WHERE code = ? AND is_active = 1',
            [$input['type']]
        );
        if ($type === null) {
            throw new ValidationException([['field' => 'type', 'key' => 'val.in']], $input);
        }
        $category = Database::one(
            'SELECT id FROM complaint_categories WHERE id = ? AND is_active = 1',
            [(int) $input['category']]
        );
        if ($category === null) {
            throw new ValidationException([['field' => 'category', 'key' => 'val.in']], $input);
        }

        $isAnonymous = $input['anonymity'] === 'anonymous';
        $contactName  = $isAnonymous ? null : ($input['contact_name'] ?? null);
        $contactPhone = $isAnonymous ? null : ($input['contact_phone'] ?? null);
        $contactEmail = $isAnonymous ? null : ($input['contact_email'] ?? null);

        // PR-02 / BR-01: mirror the schema CHECK constraints before insert
        if ($isAnonymous && ($contactName !== null || $contactPhone !== null || $contactEmail !== null)) {
            throw new ValidationException([['field' => 'anonymity', 'key' => 'val.anonymity.conflict']], $input);
        }
        if (!$isAnonymous && $userId === null
            && ($contactName === null || trim((string) $contactName) === '')) {
            throw new ValidationException([['field' => 'contact_name', 'key' => 'val.anonymity.missing']], $input);
        }

        $parentId = null;
        if ($input['type'] !== 'COMPLAINT') {
            $parentRef = (string) ($input['parent_ref'] ?? '');
            if ($parentRef === '') {
                throw new ValidationException([['field' => 'parent_ref', 'key' => 'val.complaint.parent_required']], $input);
            }
            $parent = Database::one(
                'SELECT id FROM complaints WHERE reference = ?',
                [$parentRef]
            );
            // W-17: linking to another record requires the TRACKING SECRET,
            // not just the (sequential, guessable) reference.
            $parentSecret = (string) ($input['parent_secret'] ?? '');
            $hit = TokenService::verify($parentRef, $parentSecret);
            if ($parent === null
                || $hit === null
                || $hit['entity_type'] !== 'complaint'
                || (int) $hit['entity_id'] !== (int) $parent['id']) {
                $field = $parentSecret === '' ? 'parent_secret' : 'parent_ref';
                throw new ValidationException([['field' => $field, 'key' => 'val.complaint.parent_missing']], $input);
            }
            $parentId = (int) $parent['id'];
        }

        $communeId = isset($input['commune']) && $input['commune'] !== '' ? (int) $input['commune'] : null;
        $wilayaId  = isset($input['wilaya']) && $input['wilaya'] !== '' ? (int) $input['wilaya'] : null;
        // W-14: geographic ids must exist and belong together
        if ($wilayaId !== null
            && Database::val('SELECT id FROM administrative_locations WHERE id = ? AND type = \'wilaya\'', [$wilayaId]) === null) {
            throw new ValidationException([['field' => 'wilaya', 'key' => 'val.in']], $input);
        }
        if ($communeId !== null) {
            $loc = Database::one('SELECT id, parent_id, type FROM administrative_locations WHERE id = ?', [$communeId]);
            if ($loc === null || $loc['type'] !== 'commune') {
                throw new ValidationException([['field' => 'commune', 'key' => 'val.in']], $input);
            }
            if ($wilayaId !== null && (int) $loc['parent_id'] !== $wilayaId) {
                throw new ValidationException([['field' => 'commune', 'key' => 'val.in']], $input);
            }
        }
        $occurredOn = isset($input['occurred_on']) && $input['occurred_on'] !== ''
            ? (string) $input['occurred_on'] : null;

        // Audit fix (P0-3): validate ALL attachments BEFORE any write, so a
        // failed upload can never leave a submitted complaint (or an issued
        // tracking secret) behind.
        $rawFiles = $files['attachments'] ?? null;
        $planned = [];
        if (is_array($rawFiles) && ($rawFiles['error'] ?? null) !== null) {
            $planned = UploadService::plan($rawFiles, 'complaint', $isAnonymous);
        }

        [$recordId, $reference, $secret] = Database::transaction(static function () use (
            $input, $isAnonymous, $userId, $contactName, $contactPhone, $contactEmail,
            $type, $category, $parentId, $communeId, $wilayaId, $occurredOn, $planned
        ): array {
            // W-04: reference counter advances INSIDE the transaction — the
            // counter row lock serializes concurrent submissions.
            $reference = ReferenceService::next();
            Database::run(
                'INSERT INTO complaints (reference, type_id, category_id, is_anonymous, citizen_user_id,
                   contact_full_name, contact_phone, contact_email, wilaya_id, commune_id,
                   incident_location, occurred_on, description, parent_complaint_id, status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?, \'SUBMITTED\')',
                [
                    $reference, (int) $type['id'], (int) $category['id'], $isAnonymous ? 1 : 0,
                    $isAnonymous ? null : $userId, $contactName, $contactPhone, $contactEmail,
                    $wilayaId, $communeId,
                    $input['incident_location'] ?? null, $occurredOn, (string) $input['description'], $parentId,
                ]
            );
            $id = Database::lastId();
            Database::run(
                'INSERT INTO complaint_status_history (complaint_id, from_status, to_status, actor_user_id, note)
                 VALUES (?, NULL, \'SUBMITTED\', ?, NULL)',
                [$id, $userId]
            );
            // joins the ambient transaction: revoked token + complaint commit together
            $sec = TokenService::issue('complaint', $id, $reference);
            if ($planned !== []) {
                UploadService::storePlanned($planned, 'complaint', $id, $userId);
            }
            return [$id, $reference, $sec];
        });

        // W-06: anonymous complaints log NO client fingerprint
        Logger::audit($userId, 'complaint.create', 'complaint', $recordId, [
            'reference' => $reference, 'anonymous' => $isAnonymous,
        ], !$isAnonymous);
        return ['reference' => $reference, 'secret' => $secret, 'id' => $recordId];
    }

    /** Complaint detail visible to its owner (C-10). */
    public static function findForCitizen(int $id, int $userId): ?array
    {
        $row = Database::one('SELECT * FROM complaints WHERE id = ?', [$id]);
        if ($row === null || (int) $row['citizen_user_id'] !== $userId) {
            return null;
        }
        return $row;
    }

    /** Citizen reply on own record (C-10) — non-official, citizen-visible message. */
    public static function citizenReply(int $id, int $userId, string $body, array $files): void
    {
        $record = self::findForCitizen($id, $userId);
        if ($record === null) {
            throw new AppException('val.not_owner');
        }
        // W-05: a closed or rejected case accepts no further replies
        if (in_array((string) ($record['status'] ?? ''), ['CLOSED', 'REJECTED'], true)) {
            throw new AppException('val.in');
        }
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 5000) {
            throw new ValidationException([['field' => 'reply', 'key' => 'val.required']], ['reply' => $body]);
        }
        // Audit fix (P0-3 + ATT-07): validate before writing, attach the files
        // to EXACTLY ONE owner (the open information request when one exists,
        // otherwise the reply itself), inside the transaction with compensation.
        $planned = UploadService::plan($files, 'information_request');
        Database::transaction(static function () use ($id, $userId, $body, $planned): void {
            Database::run(
                'INSERT INTO complaint_responses (complaint_id, author_user_id, body, visibility, is_official)
                 VALUES (?, ?, ?, \'CITIZEN\', 0)',
                [$id, $userId, $body]
            );
            $answerId = Database::lastId();
            $open = Database::one(
                'SELECT id FROM information_requests WHERE complaint_id = ? AND status = \'OPEN\' ORDER BY id DESC LIMIT 1',
                [$id]
            );
            if ($open !== null) {
                Database::run(
                    'UPDATE information_requests SET status = \'RESPONDED\', response_message = ?, responded_at = NOW()
                     WHERE id = ?',
                    [$body, (int) $open['id']]
                );
                Database::run(
                    'INSERT INTO complaint_status_history (complaint_id, from_status, to_status, actor_user_id, note)
                     SELECT status, status, \'UNDER_REVIEW\', ?, \'information answered\' FROM complaints WHERE id = ?',
                    [$userId, $id]
                );
                Database::run('UPDATE complaints SET status = \'UNDER_REVIEW\' WHERE id = ?', [$id]);
                if ($planned !== []) {
                    UploadService::storePlanned($planned, 'information_request', (int) $open['id'], $userId);
                }
            } elseif ($planned !== []) {
                UploadService::storePlanned($planned, 'complaint_response', $answerId, $userId);
            }
        });
        Logger::audit($userId, 'complaint.reply', 'complaint', $id, []);
    }

    /** Thread for citizen view: citizen + official CITIZEN-visibility messages only. */
    public static function threadForCitizen(int $complaintId): array
    {
        return Database::all(
            'SELECT id, author_user_id, body, visibility, is_official, created_at
             FROM complaint_responses WHERE complaint_id = ?
               AND (visibility = \'CITIZEN\' OR author_user_id = ?)
             ORDER BY created_at, id',
            [$complaintId, Rbac::userId() ?? 0]
        );
    }

    public static function history(int $complaintId): array
    {
        return Database::all(
            'SELECT from_status, to_status, actor_user_id, note, created_at
             FROM complaint_status_history WHERE complaint_id = ? ORDER BY created_at, id',
            [$complaintId]
        );
    }

    /** @return list<array<string,mixed>> active dictionaries for the form (C-13) */
    public static function dictionaries(): array
    {
        return [
            'types' => Database::all(
                'SELECT code, label_ar, label_fr FROM complaint_types WHERE is_active = 1 ORDER BY sort_order'
            ),
            'categories' => Database::all(
                'SELECT id, code, label_ar, label_fr FROM complaint_categories WHERE is_active = 1 ORDER BY sort_order'
            ),
            'communes' => Database::all(
                'SELECT id, code, name_ar, name_fr FROM administrative_locations
                 WHERE type = \'commune\' ORDER BY code'
            ),
        ];
    }
}
