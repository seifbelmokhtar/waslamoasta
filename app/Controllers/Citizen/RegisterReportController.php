<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\Validator;
use App\Core\ValidationException;
use App\Core\View;
use App\Services\RegisterReportService;

/** RegisterReportController — register-availability statements (C-05). */
final class RegisterReportController
{
    public static function showForm(): void
    {
        View::render('citizen', 'register_report', [
            'routeKey' => 'register-report', 'space' => 'citizen',
            'pageTitle' => t('regrep.title'),
        ]);
    }

    public static function submit(): void
    {
        Csrf::guard();
        $input = Validator::pick($_POST, [
            'anonymity', 'administration_name', 'statement_type', 'reported_availability',
            'occurred_on', 'occurred_time', 'incident_location', 'reason', 'explanation',
            'contact_name', 'contact_phone', 'wilaya', 'commune',
        ]);
        // W-18: flood guard for the public submission endpoint
        if (!\App\Core\RateLimiter::allow('register_report.submit', \App\Core\Client::ip(), 12, 3600)) {
            Session::flash(['type' => 'err', 'key' => 'val.rate.limited']);
            Response::redirect(url('register-report'));
        }
        $userId = Rbac::isGuest() ? null : Rbac::userId();
        try {
            $result = RegisterReportService::create($input, $_FILES, $userId);
        } catch (ValidationException $e) {
            FormState::setErrors($e->errors);
            FormState::setOld($_POST);
            FormState::setStep((int) ($_POST['form_step'] ?? 0));
            Session::flash(['type' => 'err', 'key' => $e->errors[0]['key'] ?? 'val.required']);
            Response::redirect(url('register-report'));
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
            Response::redirect(url('register-report'));
        }
        Session::set('last_submission', [
            'kind' => 'register_report',
            'reference' => $result['reference'],
            'secret' => $result['secret'],
        ]);
        Response::redirect(url('complaint/success'));
    }
}
