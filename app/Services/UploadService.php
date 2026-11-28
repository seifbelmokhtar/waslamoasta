<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Client;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Settings;

/**
 * UploadService — attachment pipeline (ATT-01..07).
 * Files live in storage/ (web-denied), stored under randomized names; the
 * original name is metadata only and never used for paths (ATT-04).
 */
final class UploadService
{
    /** Server-detected MIME => size limit key + label */
    private const ALLOWED = [
        'image/jpeg'      => ['upload.max_image_mb', 'image'],
        'image/png'       => ['upload.max_image_mb', 'image'],
        'image/webp'      => ['upload.max_image_mb', 'image'],
        'application/pdf' => ['upload.max_pdf_mb', 'pdf'],
        'audio/webm'      => ['upload.max_audio_mb', 'audio'],
        'audio/mpeg'      => ['upload.max_audio_mb', 'audio'],
        'audio/ogg'       => ['upload.max_audio_mb', 'audio'],
        'audio/wav'       => ['upload.max_audio_mb', 'audio'],
        'audio/x-wav'     => ['upload.max_audio_mb', 'audio'],
        'audio/mp4'       => ['upload.max_audio_mb', 'audio'],
        'video/mp4'       => ['upload.max_video_mb', 'video'],
        'video/webm'      => ['upload.max_video_mb', 'video'],
    ];

    private const OWNER_COLUMNS = [
        'complaint'         => 'complaint_id',
        'register_report'   => 'register_report_id',
        'reception_request' => 'reception_request_id',
        'complaint_response' => 'complaint_response_id',
        'information_request' => 'information_request_id',
    ];

    /**
     * Validate uploaded files WITHOUT moving anything (audit fix, P0-3):
     * callers validate the full submission first, then persist everything
     * inside one transaction via storePlanned().
     *
     * @param array<string,mixed> $fileEntry one entry from $_FILES
     * @return list<array{tmp:string,original:string,mime:string,size:int,kind:string,dir:string,dest:string}>
     * @throws AppException when validation fails
     */
    public static function plan(array $fileEntry, string $ownerType, bool $anonymize = false): array
    {
        if (!isset(self::OWNER_COLUMNS[$ownerType])) {
            throw new AppException('val.in');
        }
        if (($fileEntry['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [];
        }
        if (!is_array($fileEntry['name'])) {
            $fileEntry = self::normalize($fileEntry);
        }
        $planned = [];
        foreach ($fileEntry['name'] as $i => $original) {
            if ((string) $original === '') {
                continue;
            }
            $tmp = (string) $fileEntry['tmp_name'][$i];
            $err = (int) $fileEntry['error'][$i];
            if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                Logger::security('upload.error', 'warning', ['code' => $err]);
                throw new AppException('val.upload.empty_file');
            }
            $planned[] = self::validateOne($tmp, (string) $original, $ownerType, $anonymize, count($planned) + 1);
        }
        return $planned;
    }

    /**
     * Persist planned files. MUST run inside the caller's transaction so the
     * attachment rows commit atomically with the owning record; moved files
     * are removed again if anything throws (compensation), leaving neither
     * partial rows nor orphans on disk.
     *
     * @param list<array{tmp:string,original:string,mime:string,size:int,kind:string,dir:string,dest:string}> $planned
     */
    public static function storePlanned(array $planned, string $ownerType, int $ownerId, ?int $userId): int
    {
        if (!isset(self::OWNER_COLUMNS[$ownerType])) {
            throw new AppException('val.in');
        }
        $moved = [];
        try {
            $count = 0;
            foreach ($planned as $f) {
                if (!is_dir($f['dir']) && !@mkdir($f['dir'], 0755, true) && !is_dir($f['dir'])) {
                    throw new \RuntimeException('cannot create upload directory');
                }
                // W-06: images are re-encoded (GD) so EXIF metadata — GPS,
                // device identifiers — never survives to storage
                $movedNow = false;
                if ($f['kind'] === 'image' && function_exists('imagecreatefromstring')) {
                    $src = @file_get_contents($f['tmp']);
                    $img = $src === false ? false : @imagecreatefromstring($src);
                    if ($img !== false) {
                        $tmp2 = (string) tempnam(sys_get_temp_dir(), 'wasla');
                        match ($f['mime']) {
                            'image/jpeg' => imagejpeg($img, $tmp2, 88),
                            'image/png' => imagepng($img, $tmp2, 6),
                            'image/webp' => imagewebp($img, $tmp2, 88),
                            default => null,
                        };
                        imagedestroy($img);
                        if (@rename($tmp2, $f['dest'])) {
                            $moved[] = $f['dest'];
                            $movedNow = true;
                        } else {
                            @unlink($tmp2);
                            throw new \RuntimeException('re-encoded write failed');
                        }
                    }
                }
                if (!$movedNow) {
                    if (!@move_uploaded_file($f['tmp'], $f['dest'])) {
                        throw new \RuntimeException('move_uploaded_file failed');
                    }
                    $moved[] = $f['dest'];
                }
                @chmod($f['dest'], 0644);
                Database::run(
                    'INSERT INTO attachments (' . self::OWNER_COLUMNS[$ownerType]
                        . ', stored_name, original_name, mime, size_bytes, sha256, uploaded_by)
                     VALUES (?,?,?,?,?,?,?)',
                    [
                        $ownerId, basename($f['dest']),
                        mb_substr($f['original'], 0, 190), $f['mime'], $f['size'],
                        hash_file('sha256', $f['dest']) ?: str_repeat('0', 64),
                        $userId,
                    ]
                );
                Logger::audit($userId, 'attachment.create', $ownerType, $ownerId,
                    ['mime' => $f['mime'], 'size' => $f['size']]);
                $count++;
            }
            return $count;
        } catch (\Throwable $e) {
            foreach ($moved as $path) {   // compensate: no orphan files on disk
                @unlink($path);
            }
            throw $e;
        }
    }

    /** Legacy one-shot wrapper: validate then persist (no ambient transaction). */
    public static function store(array $fileEntry, string $ownerType, int $ownerId, ?int $userId): int
    {
        $planned = self::plan($fileEntry, $ownerType);
        return self::storePlanned($planned, $ownerType, $ownerId, $userId);
    }

    private const EXTENSIONS = [
        'image/jpeg' => '.jpg', 'image/png' => '.png', 'image/webp' => '.webp',
        'application/pdf' => '.pdf', 'audio/mpeg' => '.mp3', 'audio/ogg' => '.ogg',
        'audio/wav' => '.wav', 'audio/x-wav' => '.wav', 'audio/mp4' => '.m4a',
        'video/mp4' => '.mp4', 'video/webm' => '.webm',
    ];

    /** @return array{tmp:string,original:string,mime:string,size:int,kind:string,dir:string,dest:string} */
    private static function validateOne(string $tmp, string $original, string $ownerType,
                                        bool $anonymize = false, int $index = 1): array
    {
        $size = (int) filesize($tmp);
        if ($size <= 0) {
            Logger::security('upload.rejected', 'warning', ['reason' => 'empty']);
            throw new AppException('val.upload.empty_file');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        if (!isset(self::ALLOWED[$mime])) {
            Logger::security('upload.rejected', 'warning', ['reason' => 'mime', 'mime' => $mime]);
            throw new AppException('val.upload.mime');
        }
        [$limitKey, $kind] = self::ALLOWED[$mime];
        $limitBytes = Settings::getInt($limitKey, 10) * 1024 * 1024;
        if ($size > $limitBytes) {
            Logger::security('upload.rejected', 'warning', ['reason' => 'size', 'mime' => $mime, 'size' => $size]);
            throw new AppException('val.upload.too_large');
        }
        // extra plausibility check for images (double-extension tricks fail here)
        if ($kind === 'image' && @getimagesize($tmp) === false) {
            Logger::security('upload.rejected', 'warning', ['reason' => 'image-invalid', 'mime' => $mime]);
            throw new AppException('val.upload.mime');
        }

        $uploadPath = (string) ($GLOBALS['wasla_config']['app']['upload_path'] ?? '');
        if ($uploadPath === '') {
            throw new \RuntimeException('upload path not configured');
        }
        // W-06: anonymous submissions keep no file names — metadata only
        if ($anonymize) {
            $original = 'attachment-' . $index . (self::EXTENSIONS[$mime] ?? '');
        }
        $subdir = str_replace('_', '-', $ownerType) . '/' . date('Ym');
        $dir = $uploadPath . '/' . $subdir;
        $storedName = date('Ymd') . '-' . bin2hex(random_bytes(16));
        return [
            'tmp' => $tmp, 'original' => $original, 'mime' => $mime,
            'size' => $size, 'kind' => $kind, 'dir' => $dir,
            'dest' => $dir . '/' . $storedName,
        ];
    }

    /** @return array<string,array<int,mixed>> */
    private static function normalize(array $f): array
    {
        return [
            'name'     => [$f['name']],
            'type'     => [$f['type']],
            'tmp_name' => [$f['tmp_name']],
            'error'    => [$f['error']],
            'size'     => [$f['size']],
        ];
    }

    /** Stream an attachment through the authenticated gateway (ATT-08). */
    public static function stream(int $attachmentId): void
    {
        $row = Database::one(
            'SELECT stored_name, original_name, mime FROM attachments WHERE id = ? AND deleted_at IS NULL',
            [$attachmentId]
        );
        if ($row === null) {
            http_response_code(404);
            exit;
        }
        $uploadPath = (string) ($GLOBALS['wasla_config']['app']['upload_path'] ?? '');
        $path = $uploadPath . '/' . basename((string) $row['stored_name']);
        // stored under a dated subdirectory: resolve by scanning the owner dir tree
        if (!is_file($path)) {
            $found = glob($uploadPath . '/*/*/' . basename((string) $row['stored_name'])) ?: [];
            $path = $found[0] ?? '';
        }
        if ($path === '' || !is_file($path)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . (string) $row['mime']);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="attachment-' . $attachmentId . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
