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
use App\Services\DisclosureService;

/** DisclosureController — disclosure statement queue + review (A-08, BR-05). */
final class DisclosureController
{
    public static function queue(): void
    {
        Rbac::requireSpace('administration');
        View::render('administration', 'disclosure_queue', [
            'routeKey' => 'admin/disclosure', 'space' => 'administration',
            'pageTitle' => t('admin.disclosure.title'),
            'rows' => AdminService::disclosureQueue(),
        ]);
    }

    public static function review(): void
    {
        Rbac::requireSpace('administration');
        Csrf::guard();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            DisclosureService::markReviewed($id, Rbac::userId(), (string) ($_POST['note'] ?? ''));
            Session::flash(['type' => 'ok', 'key' => 'c.save']);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
        }
        Response::redirect(url('admin/disclosure'));
    }
}
