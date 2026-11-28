<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * ReferenceService — public references WS-YYYY-NNNNNN (TRK-01, BR-08).
 * W-04 (audit): the sequence lives in reference_sequences (seeded by
 * migration 004 from the highest existing reference of each year) and is
 * advanced with the LAST_INSERT_ID() trick, so the row lock is held until
 * the CALLER's transaction commits — concurrent submissions serialize on
 * this row instead of racing a MAX+1 probe. Call next() INSIDE your
 * Database::transaction.
 */
final class ReferenceService
{
    public const TYPES = ['complaint', 'register_report', 'reception_request'];

    public static function next(?string $year = null): string
    {
        $y = (int) ($year ?? date('Y'));
        Database::run(
            'INSERT INTO reference_sequences (year, last_value) VALUES (?, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE last_value = LAST_INSERT_ID(last_value + 1)',
            [$y]
        );
        $value = (int) Database::val('SELECT LAST_INSERT_ID()');
        return sprintf('WS-%d-%06d', $y, $value);
    }
}
