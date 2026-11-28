<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\Client;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\View;
use App\Services\QrCodeService;

/** Public QR document verification page (DIG-05). */
final class VerifyController
{
    public static function show(): void
    {
        $token = (string) ($_GET['t'] ?? '');
        $result = null;
        if (!RateLimiter::allow('qr.verify', Client::ip(), 30, 900)) {
            Session::flash(['type' => 'err', 'key' => 'val.rate.limited']);
        } elseif ($token !== '') {
            $result = QrCodeService::verify($token);
            if ($result === null) {
                Session::flash(['type' => 'err', 'key' => 'verify.invalid']);
            }
        }
        View::render('citizen', 'verify', [
            'routeKey' => 'verify', 'space' => 'citizen',
            'pageTitle' => t('verify.title'),
            'result' => $result,
        ]);
    }
}
