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
use App\Services\ReceptionService;

/** ReceptionController — reception requests (C-06, B3). */
final class ReceptionController
{
    public static function showForm(): void
    {
        View::render('citizen', 'reception_wizard', [
            'routeKey' => 'reception', 'space' => 'citizen', 'pageTitle' => t('recep.title'),
        ]);
    }

    public static function submit(): void
    {
        Csrf::guard();
        // W-18: flood guard for the public submission endpoint
        if (!\App\Core\RateLimiter::allow('reception.submit', \App\Core\Client::ip(), 12, 3600)) {
            Session::flash(['type' => 'err', 'key' => 'val.rate.limited']);
            Response::redirect(url('reception'));
        }
        $input = Validator::pick($_POST, [
            'reception_mode', 'subject', 'description', 'preferred_hint', 'linked_ref', 'linked_secret',
            'contact_name', 'contact_phone', 'contact_email', 'communication_method',
        ]);
        if (($input['communication_method'] ?? '') !== '') {
            $input['preferred_hint'] = trim((string) ($input['preferred_hint'] ?? '') . ' [' . (string) $input['communication_method'] . ']');
        }
        $userId = Rbac::isGuest() ? null : Rbac::userId();
        try {
            $result = ReceptionService::create($input, $userId);
            try {
                \App\Services\DocumentIssuingService::generateReceptionReceipt((int) $result['id'], $userId);
            } catch (\Throwable $e) {
                \App\Core\Logger::toFile('fatal', 'reception receipt failed: ' . $e->getMessage());
            }
        } catch (ValidationException $e) {
            $stepMap = [
                'reception_mode' => 0, 'linked_ref' => 0, 'linked_secret' => 0,
                'contact_name' => 1, 'contact_phone' => 1, 'contact_email' => 1,
                'subject' => 2, 'description' => 2,
                'preferred_hint' => 3, 'communication_method' => 3,
            ];
            $firstField = (string) ($e->errors[0]['field'] ?? '');
            $step = $stepMap[$firstField] ?? (int) ($_POST['form_step'] ?? 0);
            FormState::setErrors($e->errors);
            FormState::setOld($_POST);
            FormState::setStep($step);
            Session::flash(['type' => 'err', 'key' => $e->errors[0]['key'] ?? 'val.required']);
            Response::redirect(url('reception'));
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
            Response::redirect(url('reception'));
        }
        Session::set('last_submission', [
            'kind' => 'reception_request',
            'reference' => $result['reference'],
            'secret' => $result['secret'],
            'id' => (int) $result['id'],
        ]);
        Response::redirect(url('complaint/success'));
    }
}
