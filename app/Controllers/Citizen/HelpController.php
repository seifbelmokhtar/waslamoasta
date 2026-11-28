<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\View;

/** HelpController — public guide / FAQ for citizens (all copy via help.* keys). */
final class HelpController
{
    public static function show(): void
    {
        View::render('citizen', 'help', [
            'routeKey' => 'help',
            'space' => 'citizen',
            'pageTitle' => t('help.title'),
        ]);
    }
}
