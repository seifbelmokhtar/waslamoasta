<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\Rbac;
use App\Core\Response;
use App\Core\View;
use App\Services\DocumentIssuingService;
use App\Services\PdfDocumentService;

/** Secure citizen document centre (DIG-07). */
final class DocumentCenterController
{
    public static function index(): void
    {
        Rbac::requireSpace('citizen');
        $uid = Rbac::userId();
        View::render('citizen', 'documents', [
            'routeKey' => 'documents', 'space' => 'citizen',
            'pageTitle' => t('documents.title'),
            'documents' => $uid === null ? [] : DocumentIssuingService::listForUser($uid),
        ]);
    }

    public static function download(): void
    {
        Rbac::requireSpace('citizen');
        $uid = Rbac::userId();
        $id = (int) ($_GET['id'] ?? 0);
        if ($uid === null || $id <= 0) {
            Response::redirect(url('documents'));
        }
        $doc = DocumentIssuingService::findForOwner($id, $uid);
        if ($doc === null) {
            http_response_code(403);
            exit;
        }
        if (!PdfDocumentService::exists($doc)) {
            try {
                $doc = DocumentIssuingService::regenerate($id, $uid);
            } catch (\Throwable $e) {
                \App\Core\Logger::toFile('fatal', 'document regeneration failed: ' . $e->getMessage());
                http_response_code(404);
                exit;
            }
        }
        PdfDocumentService::stream($doc);
    }
}
