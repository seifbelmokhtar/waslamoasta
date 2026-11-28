<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\Csrf;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\TrackingService;

/** TrackingController — public tracking with reference + secret (TRK-02..07). */
final class TrackingController
{
    public static function showForm(): void
    {
        View::render('citizen', 'tracking', [
            'routeKey' => 'track', 'space' => 'citizen', 'pageTitle' => t('track.title'),
        ]);
    }

    /** GET tracking is no longer accepted (audit fix): the secret must never
     * land in server access logs or the browser history. Redirect to the form. */
    public static function resultGet(): void
    {
        Response::redirect(url('track'));
    }

    /** POST-only verification (TRK-02..06): reference + secret in the body. */
    public static function result(): void
    {
        Csrf::guard();
        // W-18: uniform flood guard — a blocked client sees the SAME redirect
        // as a wrong secret, so there is nothing to enumerate
        if (!\App\Core\RateLimiter::allow('tracking', \App\Core\Client::ip(), 60, 900)) {
            Session::flash(['type' => 'err', 'key' => 'val.record.not_found']);
            Response::redirect(url('track'));
        }
        $reference = (string) ($_POST['ref'] ?? '');
        $secret = (string) ($_POST['secret'] ?? '');
        $record = TrackingService::track($reference, $secret);
        if ($record === null) {
            Session::flash(['type' => 'err', 'key' => 'val.record.not_found']);
            Response::redirect(url('track'));
        }
        // do not keep the secret in the URL-visible session for long
        View::render('citizen', 'tracking_result', [
            'routeKey' => 'track/result', 'space' => 'citizen',
            'pageTitle' => t('track.title') . ' · ' . ($record['reference'] ?? ''),
            'record' => $record,
        ]);
    }
}
