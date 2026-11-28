<?php
declare(strict_types=1);

namespace App\Controllers\Administration;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\View;
use App\Services\AdminService;
use App\Services\RegisterReportService;

/** ReportController — register report queue + verification start (A-05). */
final class ReportController
{
    public static function list(): void
    {
        Rbac::requireSpace('administration');
        View::render('administration', 'register_reports', [
            'routeKey' => 'admin/reports', 'space' => 'administration',
            'pageTitle' => t('admin.reports.title'),
            'rows' => AdminService::reportList(),
        ]);
    }

    public static function action(): void
    {
        Rbac::requireSpace('administration');
        Csrf::guard();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            RegisterReportService::startVerification($id, Rbac::userId());
            Session::flash(['type' => 'ok', 'key' => 'admin.detail.start_verification']);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
        }
        Response::redirect(url('admin/reports'));
    }
}
