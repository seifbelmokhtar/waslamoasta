<?php
declare(strict_types=1);

namespace App\Controllers\Administration;

use App\Core\Rbac;
use App\Core\View;
use App\Services\AdminService;

/** DashboardController — intake dashboard (A-01). */
final class DashboardController
{
    public static function index(): void
    {
        Rbac::requireSpace('administration');
        View::render('administration', 'dashboard', [
            'routeKey' => 'admin', 'space' => 'administration',
            'pageTitle' => t('admin.dash.title'),
            'stats' => AdminService::dashboardStats(),
        ]);
    }
}
