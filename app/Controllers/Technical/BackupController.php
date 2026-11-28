<?php
declare(strict_types=1);

namespace App\Controllers\Technical;

use App\Core\Rbac;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\TechnicalService;

/** BackupController — trigger + authenticated download (T-06, SEC-15). */
final class BackupController
{
    public static function index(): void
    {
        Rbac::requireSpace('technical_admin');
        $latest = TechnicalService::latestBackup();
        View::render('technical', 'backup', [
            'routeKey' => 'tech/backup', 'space' => 'technical',
            'pageTitle' => t('tech.backup.title'),
            'latest' => $latest !== null ? basename($latest) : null,
            'size' => $latest !== null ? TechnicalService::backupSize($latest) : 0,
        ]);
    }

    public static function action(): void
    {
        Rbac::requireSpace('technical_admin');
        \App\Core\Csrf::guard();
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'create') {
            try {
                TechnicalService::createBackup();
                Session::flash(['type' => 'ok', 'key' => 'tech.backup.create']);
            } catch (\Throwable $e) {
                \App\Core\Logger::toFile('backup', 'failed: ' . $e->getMessage());
                Session::flash(['type' => 'err', 'key' => 'c.error.title']);
            }
            Response::redirect(url('tech/backup'));
        }
        if ($action === 'download') {
            $latest = TechnicalService::latestBackup();
            if ($latest === null) {
                http_response_code(404);
                exit;
            }
            \App\Core\Logger::audit(Rbac::userId(), 'backup.download', 'system', null,
                ['file' => basename($latest)]);   // W-22: downloads are audited
            header('Content-Type: application/sql');
            header('Content-Length: ' . (string) filesize($latest));
            header('Content-Disposition: attachment; filename="' . basename($latest) . '"');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store');
            readfile($latest);
            exit;
        }
        Response::redirect(url('tech/backup'));
    }
}
