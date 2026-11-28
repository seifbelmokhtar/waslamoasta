<?php
declare(strict_types=1);

namespace App\Controllers\Mediateur;

use App\Core\Rbac;
use App\Core\View;
use App\Services\StatisticsService;

/** StatisticsController — analytical statistics (M-08, BR-16). */
final class StatisticsController
{
    public static function index(): void
    {
        Rbac::requireSpace('mediateur');
        View::render('mediateur', 'statistics', [
            'routeKey' => 'med/statistics', 'space' => 'mediateur',
            'pageTitle' => t('med.stats.title'),
            'counters' => StatisticsService::counters(),
            'byCategory' => StatisticsService::byCategory(),
            'byCommune' => StatisticsService::byCommune(),
            'byMonth' => StatisticsService::byMonth(),
            'topAdmins' => StatisticsService::topAdministrations(),
            'reception' => StatisticsService::receptionStats(),
        ]);
    }
}
