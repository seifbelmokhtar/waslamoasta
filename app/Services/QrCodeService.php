<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;

/** Secure QR verification tokens and QR image generation (DIG-05). */
final class QrCodeService
{
    /** @return array{token:string,hash:string,id:int,url:string} */
    public static function issue(string $entityType, int $entityId, ?int $documentId, string $purpose, ?int $ttlSeconds = null): array
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        Database::run(
            'UPDATE qr_verification_tokens SET revoked_at = NOW()
             WHERE entity_type = ? AND entity_id = ? AND purpose = ? AND revoked_at IS NULL',
            [$entityType, $entityId, $purpose]
        );
        Database::run(
            'INSERT INTO qr_verification_tokens
             (token_hash, entity_type, entity_id, document_id, purpose, issued_at, expires_at)
             VALUES (?,?,?,?,?,NOW(),?)',
            [
                $hash, $entityType, $entityId, $documentId, $purpose,
                $ttlSeconds !== null ? date('Y-m-d H:i:s', time() + $ttlSeconds) : null,
            ]
        );
        $id = Database::lastId();
        return [
            'token' => $token,
            'hash' => $hash,
            'id' => $id,
            'url' => \url('verify') . '&t=' . rawurlencode($token),
        ];
    }

    public static function verify(string $token): ?array
    {
        if ($token === '' || strlen($token) > 128) {
            return null;
        }
        $hash = hash('sha256', $token);
        $row = Database::one(
            'SELECT id, entity_type, entity_id, document_id, purpose, issued_at, expires_at, access_count
             FROM qr_verification_tokens
             WHERE token_hash = ? AND revoked_at IS NULL
               AND (expires_at IS NULL OR expires_at > NOW())',
            [$hash]
        );
        if ($row === null) {
            return null;
        }
        Database::run(
            'UPDATE qr_verification_tokens SET access_count = access_count + 1, last_accessed_at = NOW() WHERE id = ?',
            [(int) $row['id']]
        );
        return $row;
    }

    public static function revoke(int $id): void
    {
        Database::run('UPDATE qr_verification_tokens SET revoked_at = NOW() WHERE id = ?', [$id]);
    }

    public static function pngDataUri(string $text): string
    {
        $builder = new Builder(
            writer: new PngWriter(),
            data: $text,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 320,
            margin: 12
        );
        $result = $builder->build();
        return $result->getDataUri();
    }
}
