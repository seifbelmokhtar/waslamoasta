<?php
declare(strict_types=1);

namespace App\Controllers\Administration;

use App\Core\Rbac;
use App\Core\View;
use App\Services\AdminService;

/** ReceptionController — reception request queue (A-04). */
final class ReceptionController
{
    public static function list(): void
    {
        Rbac::requireSpace('administration');
        View::render('administration', 'receptions', [
            'routeKey' => 'admin/receptions', 'space' => 'administration',
            'pageTitle' => t('admin.receptions.title'),
            'rows' => AdminService::receptionList(),
        ]);
    }
}
