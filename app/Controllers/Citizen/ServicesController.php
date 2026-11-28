<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\View;

/** Central citizen services landing page (DIG-00). */
final class ServicesController
{
    public static function show(): void
    {
        View::render('citizen', 'services', [
            'routeKey' => 'services', 'space' => 'citizen',
            'pageTitle' => t('services.title'),
        ]);
    }
}
