<?php
declare(strict_types=1);

namespace App\Controllers\Mediateur;

use App\Core\Rbac;
use App\Core\View;
use App\Services\MediateurService;

/** ArchiveController — archive of completed records (M-09). */
final class ArchiveController
{
    public static function index(): void
    {
        Rbac::requireSpace('mediateur');
        View::render('mediateur', 'archive', [
            'routeKey' => 'med/archive', 'space' => 'mediateur',
            'pageTitle' => t('med.archive.title'),
            'rows' => MediateurService::archive(
                (string) ($_GET['ref'] ?? ''),
                (string) ($_GET['from'] ?? ''),
                (string) ($_GET['to'] ?? '')
            ),
            'filters' => [
                'ref' => (string) ($_GET['ref'] ?? ''),
                'from' => (string) ($_GET['from'] ?? ''),
                'to' => (string) ($_GET['to'] ?? ''),
            ],
        ]);
    }
}
