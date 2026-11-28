<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;

/** Generates, stores and authorises official PDF documents (DIG-01..04). */
final class DocumentIssuingService
{
    private static function fontFace(): string
    {
        $path = str_replace('\\', '/', BASE_PATH . '/assets/fonts/NotoNaskhArabic-Variable.ttf');
        return "@font-face{font-family:'WaslaAr';src:url('file:///$path');font-weight:normal;font-style:normal;}";
    }

    private static function css(): string
    {
        return self::fontFace() . "
        *{box-sizing:border-box}
        body{font-family:'WaslaAr',DejaVu Sans,sans-serif;font-size:11pt;color:#1a1a1a;margin:0}
        .doc{direction:rtl;padding:28mm 22mm}
        .doc.ltr{direction:ltr;font-family:DejaVu Sans,sans-serif}
        .head{display:flex;justify-content:space-between;border-bottom:2px solid #1f4e78;padding-bottom:10px;margin-bottom:22px}
        .brand{font-weight:bold;color:#1f4e78;font-size:13pt}
        .small{font-size:9pt;color:#555}
        h1{font-size:18pt;text-align:center;color:#1f4e78;margin:18px 0 26px}
        table{width:100%;border-collapse:collapse;margin:14px 0}
        td,th{border:1px solid #bbb;padding:8px;vertical-align:top}
        th{background:#eef4fa;width:32%;text-align:right}
        .ltr th{text-align:left}
        .qr{text-align:center;margin-top:20px}
        .qr img{width:52mm;height:52mm}
        .statement{margin-top:22px;padding:12px;border:1px solid #1f4e78;background:#f7fafd;font-size:9.5pt;line-height:1.7}
        .footer{margin-top:30px;border-top:1px solid #bbb;padding-top:8px;font-size:8.5pt;color:#666;display:flex;justify-content:space-between}
        ";
    }

    private static function nextDocRef(): string
    {
        $y = date('Y');
        $expr = Database::driver() === 'pgsql'
            ? 'CAST(RIGHT(document_ref,6) AS INTEGER)'
            : 'CAST(SUBSTRING(document_ref,-6) AS SIGNED)';
        $n = (int) (Database::val(
            "SELECT COALESCE(MAX({$expr}),0)+1
             FROM issued_documents WHERE document_ref LIKE ?",
            ['WASLA-DOC-' . $y . '-%']
        ) ?? 1);
        return 'WASLA-DOC-' . $y . '-' . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
    }

    private static function store(string $html, string $docRef, string $entityType, int $entityId, string $docType, int $version, ?int $qrTokenId, ?int $actorId, array $metadata): array
    {
        $saved = PdfDocumentService::save($html, $docRef . '-v' . $version . '.pdf');
        Database::run(
            'INSERT INTO issued_documents
             (document_ref, entity_type, entity_id, document_type, version, stored_name, mime, size_bytes, qr_token_id, issued_by, metadata)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [
                $docRef, $entityType, $entityId, $docType, $version,
                $saved['stored_name'], 'application/pdf', $saved['size'],
                $qrTokenId, $actorId, json_encode($metadata, JSON_UNESCAPED_UNICODE),
            ]
        );
        $id = Database::lastId();
        return (array) Database::one('SELECT * FROM issued_documents WHERE id = ?', [$id]);
    }

    private static function existing(string $entityType, int $entityId, string $docType): ?array
    {
        $row = Database::one(
            'SELECT * FROM issued_documents WHERE entity_type=? AND entity_id=? AND document_type=? AND revoked_at IS NULL ORDER BY version DESC LIMIT 1',
            [$entityType, $entityId, $docType]
        );
        return $row;
    }

    public static function generateComplaintReceipt(int $complaintId, ?int $actorId, bool $force = false): array
    {
        if (!$force && ($row = self::existing('complaint', $complaintId, 'complaint_receipt')) !== null) {
            return $row;
        }
        $c = Database::one(
            'SELECT c.*, cat.label_ar AS cat_ar, cat.label_fr AS cat_fr, u.full_name
             FROM complaints c LEFT JOIN complaint_categories cat ON cat.id=c.category_id
             LEFT JOIN users u ON u.id=c.citizen_user_id WHERE c.id=?',
            [$complaintId]
        );
        if ($c === null) {
            throw new AppException('val.record.not_found');
        }
        $docRef = self::nextDocRef();
        $qr = QrCodeService::issue('complaint', $complaintId, null, 'receipt', 31536000);
        $qrImg = QrCodeService::pngDataUri($qr['url']);
        $name = $c['is_anonymous'] ? '' : (string) ($c['full_name'] ?? $c['contact_full_name'] ?? '');
        $rows = [
            ['المرجع / Référence', $c['reference']],
            ['تاريخ الإيداع / Date de dépôt', (string) $c['created_at']],
            ['التصنيف / Catégorie', (string) ($c['cat_ar'] ?? '') . ' / ' . (string) ($c['cat_fr'] ?? '')],
            ['قناة الإيداع / Canal', 'منصة وصلة الرقمية / Plateforme WASLA'],
            ['صاحب الشكوى / Déclarant', $name !== '' ? $name : 'مجهول / Anonyme'],
        ];
        $tr = '';
        foreach ($rows as $r) {
            $tr .= '<tr><th>' . htmlspecialchars($r[0], ENT_QUOTES, 'UTF-8') . '</th><td>' . htmlspecialchars($r[1], ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>' . self::css() . '</style></head><body><div class="doc">'
            . '<div class="head"><div class="brand">وسيط الجمهورية — ولاية مستغانم<br><span class="small">Médiateur de la République — Wilaya de Mostaganem</span></div>'
            . '<div class="small">' . htmlspecialchars($docRef) . '</div></div>'
            . '<h1>وصل استلام شكوى<br><span class="small">Accusé de réception d\'une réclamation</span></h1>'
            . '<table>' . $tr . '</table>'
            . '<div class="qr"><img src="' . $qrImg . '" alt="QR"><div class="small">امسح الرمز لتتبع الملف / Scannez le QR pour suivre le dossier</div></div>'
            . '<div class="statement">هذا الوصل يثبت استلام وتسجيل الشكوى إلكترونياً، ولا يُعد حكماً مسبقاً بشأن قبولها أو الفصل في موضوعها.<br>Ce récépissé atteste de la réception et de l\'enregistrement électronique de la réclamation. Il ne constitue pas une décision préalable sur sa recevabilité ou son fond.</div>'
            . '<div class="footer"><span>وصل رقم / N° ' . htmlspecialchars($docRef) . '</span><span>' . htmlspecialchars(date('Y-m-d H:i')) . '</span></div>'
            . '</div></body></html>';
        $version = $force ? ((int) (Database::val('SELECT COALESCE(MAX(version),0)+1 FROM issued_documents WHERE entity_type=? AND entity_id=? AND document_type=?', ['complaint', $complaintId, 'complaint_receipt'])) ) : 1;
        return self::store($html, $docRef, 'complaint', $complaintId, 'complaint_receipt', $version, (int) $qr['id'], $actorId, ['reference' => $c['reference']]);
    }

    public static function generateReceptionReceipt(int $requestId, ?int $actorId, bool $force = false): array
    {
        if (!$force && ($row = self::existing('reception_request', $requestId, 'reception_receipt')) !== null) {
            return $row;
        }
        $r = Database::one(
            'SELECT r.*, u.full_name FROM reception_requests r LEFT JOIN users u ON u.id=r.requester_user_id WHERE r.id=?',
            [$requestId]
        );
        if ($r === null) {
            throw new AppException('val.record.not_found');
        }
        $docRef = self::nextDocRef();
        $qr = QrCodeService::issue('reception_request', $requestId, null, 'receipt', 31536000);
        $qrImg = QrCodeService::pngDataUri($qr['url']);
        $rows = [
            ['المرجع / Référence', $r['reference']],
            ['تاريخ الإيداع / Date de dépôt', (string) $r['created_at']],
            ['الموضوع / Objet', (string) $r['subject']],
            ['الحالة / Statut', (string) $r['status']],
            ['صاحب الطلب / Demandeur', (string) ($r['full_name'] ?? $r['contact_full_name'] ?? '')],
        ];
        $tr = '';
        foreach ($rows as $x) {
            $tr .= '<tr><th>' . htmlspecialchars($x[0], ENT_QUOTES, 'UTF-8') . '</th><td>' . htmlspecialchars($x[1], ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>' . self::css() . '</style></head><body><div class="doc">'
            . '<div class="head"><div class="brand">وسيط الجمهورية — ولاية مستغانم<br><span class="small">Médiateur de la République — Wilaya de Mostaganem</span></div>'
            . '<div class="small">' . htmlspecialchars($docRef) . '</div></div>'
            . '<h1>وصل إيداع طلب استقبال<br><span class="small">Accusé de réception d\'une demande de rendez-vous</span></h1>'
            . '<table>' . $tr . '</table>'
            . '<div class="qr"><img src="' . $qrImg . '" alt="QR"><div class="small">امسح الرمز لتتبع الطلب / Scannez le QR pour suivre la demande</div></div>'
            . '<div class="statement">هذا الوصل يثبت إيداع طلب الاستقبال، ولا يعني أن الموعد قد تم تأكيده.<br>Ce récépissé atteste du dépôt de la demande de réception et ne constitue pas une confirmation de rendez-vous.</div>'
            . '<div class="footer"><span>وصل رقم / N° ' . htmlspecialchars($docRef) . '</span><span>' . htmlspecialchars(date('Y-m-d H:i')) . '</span></div>'
            . '</div></body></html>';
        $version = $force ? ((int) (Database::val('SELECT COALESCE(MAX(version),0)+1 FROM issued_documents WHERE entity_type=? AND entity_id=? AND document_type=?', ['reception_request', $requestId, 'reception_receipt'])) ) : 1;
        return self::store($html, $docRef, 'reception_request', $requestId, 'reception_receipt', $version, (int) $qr['id'], $actorId, ['reference' => $r['reference']]);
    }

    public static function generateAppointmentConfirmation(int $appointmentId, ?int $actorId, bool $force = false): array
    {
        $a = Database::one(
            'SELECT a.*, r.reference AS request_ref, r.subject, u.full_name
             FROM appointments a JOIN reception_requests r ON r.id=a.reception_request_id
             LEFT JOIN users u ON u.id=r.requester_user_id WHERE a.id=?',
            [$appointmentId]
        );
        if ($a === null) {
            throw new AppException('val.record.not_found');
        }
        if (($a['status'] ?? '') !== 'CONFIRMED') {
            throw new AppException('val.in');
        }
        $prev = self::existing('appointment', $appointmentId, 'appointment_confirmation');
        if (!$force && $prev !== null) {
            return $prev;
        }
        if ($prev !== null) {
            Database::run('UPDATE issued_documents SET revoked_at=NOW() WHERE id=?', [$prev['id']]);
            if ($prev['qr_token_id'] !== null) {
                QrCodeService::revoke((int) $prev['qr_token_id']);
            }
        }
        $docRef = self::nextDocRef();
        $qr = QrCodeService::issue('appointment', $appointmentId, null, 'appointment', 31536000);
        $qrImg = QrCodeService::pngDataUri($qr['url']);
        $rows = [
            ['مرجع الموعد / Référence rendez-vous', 'APPT-' . str_pad((string) $appointmentId, 6, '0', STR_PAD_LEFT)],
            ['مرجع الطلب / Demande liée', (string) $a['request_ref']],
            ['اسم المواطن / Citoyen', (string) ($a['full_name'] ?? $a['subject'] ?? '')],
            ['التاريخ والوقت / Date et heure', (string) $a['scheduled_at']],
            ['المكان / Lieu', (string) ($a['location'] ?? 'مقر الوسيط / Siège du Médiateur')],
            ['تاريخ الإصدار / Émis le', date('Y-m-d H:i')],
        ];
        $tr = '';
        foreach ($rows as $x) {
            $tr .= '<tr><th>' . htmlspecialchars($x[0], ENT_QUOTES, 'UTF-8') . '</th><td>' . htmlspecialchars($x[1], ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>' . self::css() . '</style></head><body><div class="doc">'
            . '<div class="head"><div class="brand">وسيط الجمهورية — ولاية مستغانم<br><span class="small">Médiateur de la République — Wilaya de Mostaganem</span></div>'
            . '<div class="small">' . htmlspecialchars($docRef) . '</div></div>'
            . '<h1>استدعاء رسمي لموعد استقبال<br><span class="small">Confirmation officielle de rendez-vous</span></h1>'
            . '<table>' . $tr . '</table>'
            . '<div class="statement">يرجى الحضور في الموعد المحدد مع إبراز هذا الاستدعاء ووثيقة التعريف.<br>Veuillez vous présenter à l\'heure indiquée avec cette confirmation et une pièce d\'identité.</div>'
            . '<div class="qr"><img src="' . $qrImg . '" alt="QR"><div class="small">امسح الرمز للتحقق من الموعد / Scannez pour vérifier le rendez-vous</div></div>'
            . '<div class="footer"><span>وثيقة / Document ' . htmlspecialchars($docRef) . '</span><span>' . htmlspecialchars(date('Y-m-d H:i')) . '</span></div>'
            . '</div></body></html>';
        $version = (int) (Database::val('SELECT COALESCE(MAX(version),0)+1 FROM issued_documents WHERE entity_type=? AND entity_id=? AND document_type=?', ['appointment', $appointmentId, 'appointment_confirmation']));
        return self::store($html, $docRef, 'appointment', $appointmentId, 'appointment_confirmation', $version, (int) $qr['id'], $actorId, ['appointment_id' => $appointmentId, 'request_ref' => $a['request_ref']]);
    }

    public static function listForUser(int $userId): array
    {
        return Database::all(
            'SELECT d.* FROM issued_documents d
             LEFT JOIN complaints c ON d.entity_type="complaint" AND d.entity_id=c.id
             LEFT JOIN reception_requests r ON d.entity_type="reception_request" AND d.entity_id=r.id
             LEFT JOIN appointments a ON d.entity_type="appointment" AND d.entity_id=a.id
             LEFT JOIN reception_requests ar ON a.reception_request_id=ar.id
             WHERE (c.citizen_user_id=? OR r.requester_user_id=? OR ar.requester_user_id=?)
               AND d.revoked_at IS NULL ORDER BY d.issued_at DESC',
            [$userId, $userId, $userId]
        );
    }

    public static function findForOwner(int $docId, int $userId): ?array
    {
        $row = Database::one(
            'SELECT d.* FROM issued_documents d
             LEFT JOIN complaints c ON d.entity_type="complaint" AND d.entity_id=c.id
             LEFT JOIN reception_requests r ON d.entity_type="reception_request" AND d.entity_id=r.id
             LEFT JOIN appointments a ON d.entity_type="appointment" AND d.entity_id=a.id
             LEFT JOIN reception_requests ar ON a.reception_request_id=ar.id
             WHERE d.id=? AND (c.citizen_user_id=? OR r.requester_user_id=? OR ar.requester_user_id=?) AND d.revoked_at IS NULL',
            [$docId, $userId, $userId, $userId]
        );
        return $row;
    }

    public static function regenerate(int $docId, int $actorId): array
    {
        $doc = Database::one('SELECT * FROM issued_documents WHERE id=?', [$docId]);
        if ($doc === null) {
            throw new AppException('val.record.not_found');
        }
        return match ((string) $doc['document_type']) {
            'complaint_receipt' => self::generateComplaintReceipt((int) $doc['entity_id'], $actorId, true),
            'reception_receipt' => self::generateReceptionReceipt((int) $doc['entity_id'], $actorId, true),
            'appointment_confirmation' => self::generateAppointmentConfirmation((int) $doc['entity_id'], $actorId, true),
            default => throw new AppException('val.in'),
        };
    }
}
