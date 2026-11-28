<?php
declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Server-side PDF rendering and private storage (DIG-04). */
final class PdfDocumentService
{
    private static function storageRoot(): string
    {
        $config = $GLOBALS['wasla_config'] ?? [];
        $logPath = (string) ($config['app']['log_path'] ?? (BASE_PATH . '/storage/logs'));
        return rtrim(dirname($logPath), '/\\');
    }

    private static function dompdf(): Dompdf
    {
        $options = new Options();
        $options->setFontDir(BASE_PATH . '/assets/fonts');
        $options->setFontCache(self::storageRoot() . '/cache');
        $options->setDefaultFont('NotoNaskhArabic');
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        if (!is_dir(self::storageRoot() . '/cache')) {
            mkdir(self::storageRoot() . '/cache', 0700, true);
        }
        return new Dompdf($options);
    }

    public static function render(string $html): string
    {
        $pdf = self::dompdf();
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        return $pdf->output();
    }

    /** @return array{path:string,size:int,stored_name:string} */
    public static function save(string $html, string $storedName): array
    {
        $bytes = self::render($html);
        $dir = self::storageRoot() . '/documents/' . date('Ym');
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $path = $dir . '/' . basename($storedName);
        file_put_contents($path, $bytes);
        chmod($path, 0600);
        return ['path' => $path, 'size' => strlen($bytes), 'stored_name' => basename($storedName)];
    }

    public static function exists(array $row): bool
    {
        $config = $GLOBALS['wasla_config'] ?? [];
        $logPath = (string) ($config['app']['log_path'] ?? (BASE_PATH . '/storage/logs'));
        $path = rtrim(dirname($logPath), '/\\') . '/documents/' . date('Ym', strtotime((string) $row['issued_at'])) . '/' . basename((string) $row['stored_name']);
        return is_file($path);
    }

    /** Stream an issued document with strict headers. */
    public static function stream(array $row): void
    {
        $config = $GLOBALS['wasla_config'] ?? [];
        $logPath = (string) ($config['app']['log_path'] ?? (BASE_PATH . '/storage/logs'));
        $path = rtrim(dirname($logPath), '/\\') . '/documents/' . date('Ym', strtotime((string) $row['issued_at'])) . '/' . basename((string) $row['stored_name']);
        if (!is_file($path)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: application/pdf');
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . basename((string) $row['document_ref']) . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
