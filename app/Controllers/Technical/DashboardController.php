<?php
declare(strict_types=1);

namespace App\Controllers\Technical;

use App\Core\Database;
use App\Core\Rbac;
use App\Core\View;

/** DashboardController — technical console home (T-03..T-08 overview). */
final class DashboardController
{
    public static function index(): void
    {
        Rbac::requireSpace('technical_admin');
        $migrations = Database::all('SELECT version, name, applied_at FROM schema_migrations ORDER BY version');
        $dbOk = Database::isAlive();
        $backup = \App\Services\TechnicalService::latestBackup();
        View::render('technical', 'dashboard', [
            'routeKey' => 'tech', 'space' => 'technical',
            'pageTitle' => t('tech.dash.title'),
            'dbOk' => $dbOk,
            'migrations' => $migrations,
            'backup' => $backup !== null ? basename($backup) : null,
            'accounts' => Database::val('SELECT COUNT(*) FROM users'),
        ]);
    }
}
