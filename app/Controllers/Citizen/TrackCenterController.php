<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\View;

/** Unified secure tracking entry point (DIG-08). */
final class TrackCenterController
{
    public static function show(): void
    {
        View::render('citizen', 'track_center', [
            'routeKey' => 'track/center', 'space' => 'citizen',
            'pageTitle' => t('track.center.title'),
        ]);
    }
}
