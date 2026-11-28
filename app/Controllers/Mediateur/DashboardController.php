<?php
declare(strict_types=1);

namespace App\Controllers\Mediateur;

use App\Core\Rbac;
use App\Core\View;
use App\Services\MediateurService;

/** DashboardController — oversight dashboard (M-01). */
final class DashboardController
{
    public static function index(): void
    {
        Rbac::requireSpace('mediateur');
        View::render('mediateur', 'dashboard', [
            'routeKey' => 'med', 'space' => 'mediateur',
            'pageTitle' => t('med.dash.title'),
            'stats' => MediateurService::dashboardStats(),
            'byCategory' => \App\Services\StatisticsService::byCategory(),
            'topAdmins' => \App\Services\StatisticsService::topAdministrations(),
        ]);
    }
}
