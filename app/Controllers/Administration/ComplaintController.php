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

/** ComplaintController — intake list, detail, permitted actions (A-02..A-07). */
final class ComplaintController
{
    public static function list(): void
    {
        Rbac::requireSpace('administration');
        $f = [
            'status' => (string) ($_GET['status'] ?? ''),
            'type' => (string) ($_GET['type'] ?? ''),
            'category' => (string) ($_GET['category'] ?? ''),
            'commune' => (string) ($_GET['commune'] ?? ''),
            'from' => (string) ($_GET['from'] ?? ''),
            'to' => (string) ($_GET['to'] ?? ''),
            'q' => (string) ($_GET['q'] ?? ''),
            'ref' => (string) ($_GET['ref'] ?? ''),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = AdminService::complaintList($f, 25, $page);
        View::render('administration', 'complaints', [
            'routeKey' => 'admin/complaints', 'space' => 'administration',
            'pageTitle' => t('admin.complaints.title'),
            'rows' => $result['rows'], 'total' => $result['total'],
            'pages' => $result['pages'], 'page' => $page,
            'filters' => $f,
        ]);
    }

    public static function detail(): void
    {
        Rbac::requireSpace('administration');
        $id = (int) ($_GET['id'] ?? 0);
        try {
            $record = AdminService::detail($id);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
            Response::redirect(url('admin/complaints'));
        }
        View::render('administration', 'complaint_detail', [
            'routeKey' => 'admin/complaint', 'space' => 'administration',
            'pageTitle' => t('admin.detail.title') . ' ' . $record['reference'],
            'record' => $record,
        ]);
    }

    public static function action(): void
    {
        Rbac::requireSpace('administration');
        Csrf::guard();
        $id = (int) ($_POST['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $actor = Rbac::userId();
        try {
            switch ($action) {
                case 'receive': AdminService::receiveComplaint($id, $actor); break;
                case 'start_review': AdminService::startReview($id, $actor); break;
                case 'save_note': AdminService::saveInternalNote('complaint', $id, $actor, (string) ($_POST['note'] ?? '')); break;
                default: throw new AppException('val.in');
            }
            Session::flash(['type' => 'ok', 'key' => 'c.save']);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
        }
        Response::redirect(url('admin/complaint') . '&id=' . $id);
    }
}
