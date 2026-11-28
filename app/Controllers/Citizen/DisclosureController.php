<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Services\DisclosureService;

/** DisclosureController — disclosure-pressure statements (C-09, BR-05). */
final class DisclosureController
{
    public static function showForm(): void
    {
        View::render('citizen', 'disclosure', [
            'routeKey' => 'disclosure', 'space' => 'citizen', 'pageTitle' => t('disclosure.title'),
        ]);
    }

    public static function submit(): void
    {
        Csrf::guard();
        // W-18: flood guard for the public submission endpoint
        if (!\App\Core\RateLimiter::allow('disclosure.submit', \App\Core\Client::ip(), 12, 3600)) {
            Session::flash(['type' => 'err', 'key' => 'val.rate.limited']);
            Response::redirect(url('disclosure'));
        }
        $input = Validator::pick($_POST, [
            'related_ref', 'related_secret', 'q1', 'q2', 'q3', 'q4', 'q5', 'explanation',
        ]);
        $userId = Rbac::isGuest() ? null : Rbac::userId();
        try {
            DisclosureService::create($input, $userId);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
            Response::redirect(url('disclosure'));
        }
        Session::flash(['type' => 'ok', 'key' => 'regrep.success.title']);
        Response::redirect(url('disclosure'));
    }
}
