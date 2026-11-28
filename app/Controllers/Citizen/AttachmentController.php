<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\Database;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\View;
use App\Services\UploadService;

/**
 * AttachmentController — authenticated download gateway (ATT-08).
 * Citizens access only attachments of their own records; institutional
 * roles access via their spaces; tracking-session holders do NOT get
 * attachments (public tracking shows data only, TRK-07).
 */
final class AttachmentController
{
    public static function download(): void
    {
        // SEC-08: this route is intentionally outside CITIZEN_GATED so that
        // institutional roles can reach it. Revalidate the account here,
        // otherwise a disabled/reset session could keep downloading files.
        Rbac::requireActiveUser();
        $id = (int) ($_GET['id'] ?? 0);
        // all five owner columns — the ownership matrix checks each of them
        $row = Database::one(
            'SELECT id, complaint_id, register_report_id, reception_request_id,
                    complaint_response_id, information_request_id
             FROM attachments WHERE id = ? AND deleted_at IS NULL',
            [$id]
        );
        if ($row === null) {
            http_response_code(404);
            exit;
        }
        if (self::mayAccess($row)) {
            UploadService::stream($id);
        }
        http_response_code(403);
        exit;
    }

    /** @param array<string,mixed> $row */
    private static function mayAccess(array $row): bool
    {
        if (Rbac::isGuest()) {
            return false;
        }
        if (Rbac::can('mediateur') || Rbac::can('technical_admin')) {
            return true;
        }
        if (!Rbac::can('citizen')) {
            return false;
        }
        $uid = Rbac::userId();
        // Audit fix (P1): ownership is enforced for EVERY attachment owner
        // type, not only complaints.
        // 1. complaint-owned
        if ((int) ($row['complaint_id'] ?? 0) > 0) {
            $owner = Database::val(
                'SELECT citizen_user_id FROM complaints WHERE id = ?',
                [(int) $row['complaint_id']]
            );
            return $owner !== null && (int) $owner === $uid;
        }
        // 2. register-report-owned (own notification, identified submissions only)
        if ((int) ($row['register_report_id'] ?? 0) > 0) {
            $owner = Database::val(
                'SELECT reporter_user_id FROM register_reports WHERE id = ?',
                [(int) $row['register_report_id']]
            );
            return $owner !== null && (int) $owner === $uid;
        }
        // 3. reception-request-owned
        if ((int) ($row['reception_request_id'] ?? 0) > 0) {
            $owner = Database::val(
                'SELECT requester_user_id FROM reception_requests WHERE id = ?',
                [(int) $row['reception_request_id']]
            );
            return $owner !== null && (int) $owner === $uid;
        }
        // 4. complaint_response-owned → through the parent complaint
        if ((int) ($row['complaint_response_id'] ?? 0) > 0) {
            $owner = Database::val(
                'SELECT c.citizen_user_id FROM complaint_responses r
                 JOIN complaints c ON c.id = r.complaint_id WHERE r.id = ?',
                [(int) $row['complaint_response_id']]
            );
            return $owner !== null && (int) $owner === $uid;
        }
        // 5. information_request-owned → through the parent complaint
        if ((int) ($row['information_request_id'] ?? 0) > 0) {
            $owner = Database::val(
                'SELECT c.citizen_user_id FROM information_requests i
                 JOIN complaints c ON c.id = i.complaint_id WHERE i.id = ?',
                [(int) $row['information_request_id']]
            );
            return $owner !== null && (int) $owner === $uid;
        }
        return false;
    }
}
