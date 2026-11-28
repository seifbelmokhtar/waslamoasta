<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\Database;
use App\Core\Lang;
use App\Core\View;

/** PageController — public pages. */
final class PageController
{
    public static function home(): void
    {
        View::render('citizen', 'home', [
            'routeKey' => 'home', 'space' => 'citizen', 'pageTitle' => t('app.tagline'),
        ]);
    }

    public static function about(): void
    {
        View::render('citizen', 'home', [
            'routeKey' => 'about', 'space' => 'citizen', 'pageTitle' => t('home.about.title'),
        ]);
    }

    public static function error(int $code = 404): void
    {
        http_response_code($code);
        View::render('citizen', 'error', [
            'routeKey' => 'error/' . $code, 'space' => 'citizen',
            'pageTitle' => t($code === 403 ? 'c.error.403' : 'c.error.404'),
            'errorCode' => (string) $code,
        ]);
        exit;
    }

    /** Commune list fragment target for dynamic selects (used by forms). */
    public static function communes(): array
    {
        return Database::all(
            "SELECT id, code, name_ar, name_fr FROM administrative_locations
             WHERE type = 'commune' ORDER BY code"
        );
    }
}
