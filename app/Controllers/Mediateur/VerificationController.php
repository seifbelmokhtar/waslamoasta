<?php
declare(strict_types=1);

namespace App\Controllers\Mediateur;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\View;
use App\Services\MediateurService;
use App\Services\RegisterReportService;

/** VerificationController — verification outcomes (M-10, BR-04). */
final class VerificationController
{
    public static function list(): void
    {
        Rbac::requireSpace('mediateur');
        View::render('mediateur', 'verifications', [
            'routeKey' => 'med/verifications', 'space' => 'mediateur',
            'pageTitle' => t('med.verifications.title'),
            'rows' => MediateurService::verificationList(),
        ]);
    }

    public static function outcome(): void
    {
        Rbac::requireSpace('mediateur');
        Csrf::guard();
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        try {
            RegisterReportService::setOutcome(
                $id, Rbac::userId(), $status,
                (string) ($_POST['verified_availability'] ?? ''),
                (string) ($_POST['note'] ?? '')
            );
            Session::flash(['type' => 'ok', 'key' => 'c.save']);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
        }
        Response::redirect(url('med/verifications'));
    }
}
