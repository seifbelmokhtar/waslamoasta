<?php
declare(strict_types=1);

namespace App\Controllers\Technical;

use App\Core\Rbac;
use App\Core\View;

/** LogController — audit + security log viewers (T-04/T-05, SEC-11/12). */
final class LogController
{
    public static function audit(): void
    {
        Rbac::requireSpace('technical_admin');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $data = \App\Services\TechnicalService::auditLogs($page);
        View::render('technical', 'logs_audit', [
            'routeKey' => 'tech/audit-logs', 'space' => 'technical',
            'pageTitle' => t('tech.logs.title'),
            'rows' => $data['rows'], 'total' => $data['total'], 'page' => $page,
        ]);
    }

    public static function security(): void
    {
        Rbac::requireSpace('technical_admin');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $data = \App\Services\TechnicalService::securityLogs($page);
        View::render('technical', 'logs_security', [
            'routeKey' => 'tech/security-logs', 'space' => 'technical',
            'pageTitle' => t('tech.secl.title'),
            'rows' => $data['rows'], 'total' => $data['total'], 'page' => $page,
        ]);
    }

    public static function errors(): void
    {
        Rbac::requireSpace('technical_admin');
        View::render('technical', 'errors', [
            'routeKey' => 'tech/errors', 'space' => 'technical',
            'pageTitle' => t('tech.errors.title'),
            'rows' => array_slice(
                \App\Services\TechnicalService::securityLogs(1)['rows'], 0, 50
            ),
        ]);
    }
}
