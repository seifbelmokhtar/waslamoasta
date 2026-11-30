<?php
declare(strict_types=1);

namespace App\Controllers\Mediateur;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\ValidationException;
use App\Core\View;
use App\Services\AdminService;
use App\Services\MediateurService;

/** ReviewController — review detail + decisions (M-02..M-05, BR-06). */
final class ReviewController
{
    public static function detail(): void
    {
        Rbac::requireSpace('mediateur');
        $id = (int) ($_GET['id'] ?? 0);
        try {
            $record = MediateurService::reviewDetail($id);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
            Response::redirect(url('med'));
        }
        View::render('mediateur', 'review_detail', [
            'routeKey' => 'med/review', 'space' => 'mediateur',
            'pageTitle' => t('med.review.title') . ' ' . $record['reference'],
            'record' => $record,
        ]);
    }

    public static function action(): void
    {
        Rbac::requireSpace('mediateur');
        Csrf::guard();
        $id = (int) ($_POST['complaint_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $actor = Rbac::userId();
        try {
            switch ($action) {
                case 'accept': MediateurService::accept($id, $actor); break;
                case 'reject': MediateurService::reject($id, $actor, (string) ($_POST['reject_reason'] ?? '')); break;
                case 'respond': MediateurService::respond($id, $actor, (string) ($_POST['body'] ?? ''), (string) ($_POST['visibility'] ?? 'CITIZEN')); break;
                case 'info_request': MediateurService::requestInfo($id, $actor, (string) ($_POST['message'] ?? ''), (string) ($_POST['deadline'] ?? '')); break;
                case 'info_cancel': MediateurService::cancelInfoRequest((int) ($_POST['request_id'] ?? 0), $actor, (string) ($_POST['cancel_reason'] ?? '')); break;
                case 'close': MediateurService::close($id, $actor); break;
                default: throw new AppException('val.in');
            }
            Session::flash(['type' => 'ok', 'key' => 'c.save']);
        } catch (ValidationException $e) {
            FormState::setErrors($e->errors);
            FormState::setOld($_POST);
            FormState::setStep((int) ($_POST['form_step'] ?? 0));
            Session::flash(['type' => 'err', 'key' => $e->errors[0]['key'] ?? 'val.required']);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
        }
        Response::redirect(url('med/review') . '&id=' . $id);
    }
}
