<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Settings;

/**
 * StatisticsService — analytical statistics only (M-08, BR-16).
 * Real SQL aggregates; drill-down groups smaller than statistics.min_group_size
 * are suppressed (privacy threshold, provisional flag L5).
 */
final class StatisticsService
{
    private static function minGroup(): int
    {
        return max(1, Settings::getInt('statistics.min_group_size', 5));
    }

    /** @return list<array{label_ar:string,label_fr:string,total:int}> */
    public static function byCategory(): array
    {
        $rows = Database::all(
            'SELECT cat.label_ar, cat.label_fr, COUNT(*) AS total
             FROM complaints c JOIN complaint_categories cat ON cat.id = c.category_id
             GROUP BY cat.id ORDER BY total DESC'
        );
        return self::filterSmall($rows);
    }

    /** @return list<array{label_ar:string,label_fr:string,total:int}> */
    public static function byCommune(): array
    {
        $rows = Database::all(
            'SELECT co.name_ar AS label_ar, co.name_fr AS label_fr, COUNT(*) AS total
             FROM complaints c JOIN administrative_locations co ON co.id = c.commune_id
             GROUP BY co.id ORDER BY total DESC'
        );
        return self::filterSmall($rows);
    }

    /** Monthly evolution for the last 12 months. */
    public static function byMonth(): array
    {
        $sql = Database::driver() === 'pgsql'
            ? "SELECT TO_CHAR(created_at, 'YYYY-MM') AS month, COUNT(*) AS total
               FROM complaints
               WHERE created_at >= (NOW() - INTERVAL '12 months')
               GROUP BY 1 ORDER BY 1"
            : "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
               FROM complaints
               WHERE created_at >= (NOW() - INTERVAL 12 MONTH)
               GROUP BY month ORDER BY month";
        return Database::all($sql);
    }

    /** Register reports by administration (most-signalled, M-07). */
    public static function topAdministrations(): array
    {
        $rows = Database::all(
            'SELECT administration_name AS label_ar, administration_name AS label_fr, COUNT(*) AS total
             FROM register_reports GROUP BY administration_name ORDER BY total DESC LIMIT 15'
        );
        return self::filterSmall($rows);
    }

    /** Reception request counters. */
    public static function receptionStats(): array
    {
        return Database::all(
            'SELECT status, COUNT(*) AS total FROM reception_requests GROUP BY status ORDER BY total DESC'
        );
    }

    public static function counters(): array
    {
        return [
            'total' => (int) (Database::val('SELECT COUNT(*) FROM complaints') ?? 0),
            'open' => (int) (Database::val(
                "SELECT COUNT(*) FROM complaints WHERE status NOT IN ('CLOSED','REJECTED')") ?? 0),
            'closed' => (int) (Database::val(
                "SELECT COUNT(*) FROM complaints WHERE status IN ('CLOSED','REJECTED')") ?? 0),
            'reports' => (int) (Database::val('SELECT COUNT(*) FROM register_reports') ?? 0),
        ];
    }

    /** Suppress drill-down groups below the privacy threshold (BR-16). */
    private static function filterSmall(array $rows): array
    {
        $min = self::minGroup();
        return array_values(array_filter($rows, static fn (array $r): bool => (int) $r['total'] >= $min));
    }
}
