<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;

/**
 * TrackingService — public tracking view (TRK-06/07, BR-07).
 * Public data only: status, dates, category, location, history, official
 * citizen-visible responses. No identity, no internal notes, no attachments.
 */
final class TrackingService
{
    /** @return array<string,mixed>|null null = uniform failure (no cause leak) */
    public static function track(string $reference, string $secret): ?array
    {
        $hit = TokenService::verify($reference, $secret);
        if ($hit === null) {
            Logger::security('tracking.fail', 'info', ['reference_prefix' => mb_substr($reference, 0, 7)]);
            return null;
        }
        $record = match ($hit['entity_type']) {
            'complaint'         => self::complaintView($hit['entity_id']),
            'register_report'   => self::registerView($hit['entity_id']),
            'reception_request' => self::receptionView($hit['entity_id']),
            default             => null,
        };
        if ($record === null) {
            return null;
        }
        Logger::audit(null, 'tracking.access', $hit['entity_type'], $hit['entity_id'], []);
        return $record;
    }

    private static function complaintView(int $id): ?array
    {
        $c = Database::one(
            'SELECT c.reference, c.status, c.created_at, c.occurred_on, c.incident_location,
                    t.label_ar AS type_ar, t.label_fr AS type_fr,
                    cat.label_ar AS category_ar, cat.label_fr AS category_fr,
                    w.name_ar AS wilaya_ar, w.name_fr AS wilaya_fr,
                    co.name_ar AS commune_ar, co.name_fr AS commune_fr
             FROM complaints c
             JOIN complaint_types t ON t.id = c.type_id
             JOIN complaint_categories cat ON cat.id = c.category_id
             LEFT JOIN administrative_locations w ON w.id = c.wilaya_id
             LEFT JOIN administrative_locations co ON co.id = c.commune_id
             WHERE c.id = ?',
            [$id]
        );
        if ($c === null) {
            return null;
        }
        $c['history'] = Database::all(
            'SELECT from_status, to_status, created_at FROM complaint_status_history
             WHERE complaint_id = ? ORDER BY created_at, id',
            [$id]
        );
        $c['replies'] = Database::all(
            'SELECT body, created_at FROM complaint_responses
             WHERE complaint_id = ? AND visibility = \'CITIZEN\' AND is_official = 1
             ORDER BY created_at, id',
            [$id]
        );
        $c['kind'] = 'complaint';
        return $c;
    }

    private static function registerView(int $id): ?array
    {
        $r = Database::one(
            'SELECT reference, verification_status AS status, created_at, administration_name,
                    statement_type, reported_availability
             FROM register_reports WHERE id = ?',
            [$id]
        );
        if ($r === null) {
            return null;
        }
        $r['history'] = Database::all(
            'SELECT from_status, to_status, created_at FROM register_report_status_history
             WHERE register_report_id = ? ORDER BY created_at, id',
            [$id]
        );
        $r['replies'] = [];
        $r['kind'] = 'register_report';
        return $r;
    }

    private static function receptionView(int $id): ?array
    {
        $q = Database::one(
            'SELECT reference, status, created_at, subject
             FROM reception_requests WHERE id = ?',
            [$id]
        );
        if ($q === null) {
            return null;
        }
        $q['history'] = Database::all(
            'SELECT from_status, to_status, created_at FROM reception_request_status_history
             WHERE reception_request_id = ? ORDER BY created_at, id',
            [$id]
        );
        $q['replies'] = Database::all(
            'SELECT status, scheduled_at, location FROM appointments
             WHERE reception_request_id = ? AND status IN (\'PROPOSED\',\'CONFIRMED\',\'RESCHEDULED\')
             ORDER BY scheduled_at',
            [$id]
        );
        $q['kind'] = 'reception_request';
        return $q;
    }
}
