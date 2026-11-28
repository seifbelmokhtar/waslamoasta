<?php
declare(strict_types=1);

/**
 * WASLA — application bootstrap (require'd by index.php and install.php).
 * Order: error handling FIRST (W-24: a database failure must reach the
 * generic error page, never a blank page), then autoloader → config →
 * database (if installed) → settings → session → security headers.
 */

use App\Core\Autoloader;
use App\Core\Database;
use App\Core\InstallLock;
use App\Core\Session;
use App\Core\Settings;

define('BASE_PATH', dirname(__DIR__));

// ── error handling (SEC-16) — registered before anything can fail (W-24) ──
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', sys_get_temp_dir() . '/php-errors.log');

set_exception_handler(static function (Throwable $e): void {
    \App\Core\Logger::toFile('fatal', $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    $dev = ($GLOBALS['wasla_config']['app']['env'] ?? 'prod') === 'dev';
    if ($dev) {
        echo '<pre style="direction:ltr;text-align:left">' . htmlspecialchars((string) $e, ENT_QUOTES) . '</pre>';
    } else {
        // generic failure page, no technical details (SEC-16)
        echo '<!DOCTYPE html><meta charset="utf-8"><title>Error</title>'
            . '<div style="font-family:sans-serif;text-align:center;padding:4rem">'
            . '<h1>' . htmlspecialchars(t('c.error.title')) . '</h1>'
            . '<p>' . htmlspecialchars(t('c.error.body')) . '</p></div>';
    }
    exit;
});

require BASE_PATH . '/app/Core/Autoloader.php';
require BASE_PATH . '/app/Core/helpers.php';
Autoloader::register();
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
}

// ── configuration ──
$configFile = BASE_PATH . '/config/config.php';
$GLOBALS['wasla_config'] = is_file($configFile) ? require $configFile : [];

// Vercel / container fallback: configuration comes from environment variables.
// Neon Postgres exposes POSTGRES_URL; plain MySQL deployments expose DB_*.
if ($GLOBALS['wasla_config'] === [] && (getenv('POSTGRES_URL') !== false || getenv('DB_HOST') !== false)) {
    $storage = (string) (getenv('WASLA_STORAGE') ?: (sys_get_temp_dir() . '/waslamoasta-storage'));
    foreach (['', '/logs', '/uploads', '/backups', '/documents', '/cache'] as $sub) {
        $dir = $storage . $sub;
        if (!is_dir($dir)) { @mkdir($dir, 0700, true); }
    }
    $dbConfig = [];
    $pgUrl = getenv('POSTGRES_URL_NON_POOLING');
    if ($pgUrl === false || $pgUrl === '') {
        $pgUrl = getenv('POSTGRES_URL');
    }
    if ($pgUrl !== false && $pgUrl !== '') {
        $u = parse_url($pgUrl);
        $query = [];
        parse_str((string) ($u['query'] ?? ''), $query);
        $pgHost = (string) ($u['host'] ?? '');
        $endpoint = explode('.', $pgHost)[0];
        $dbConfig = [
            'driver' => 'pgsql',
            'host' => $pgHost,
            'port' => (string) ($u['port'] ?? '5432'),
            'name' => ltrim((string) ($u['path'] ?? ''), '/'),
            'user' => (string) ($u['user'] ?? ''),
            'pass' => (string) ($u['pass'] ?? ''),
            'sslmode' => (string) ($query['sslmode'] ?? 'require'),
            'options' => (string) ($query['options'] ?? ('endpoint=' . $endpoint)),
        ];
    } else {
        $dbConfig = [
            'driver' => 'mysql',
            'host' => (string) getenv('DB_HOST'),
            'port' => (string) (getenv('DB_PORT') ?: '3306'),
            'name' => (string) (getenv('DB_NAME') ?: ''),
            'user' => (string) (getenv('DB_USER') ?: ''),
            'pass' => (string) (getenv('DB_PASS') !== false ? getenv('DB_PASS') : ''),
            'charset' => 'utf8mb4',
        ];
    }
    $GLOBALS['wasla_config'] = [
        'db' => $dbConfig,
        'app' => [
            'env' => (string) (getenv('APP_ENV') ?: 'prod'),
            'log_path' => $storage . '/logs',
            'upload_path' => $storage . '/uploads',
            'backup_path' => $storage . '/backups',
            'lock_path' => $storage . '/installed.lock',
        ],
    ];
}

if ($GLOBALS['wasla_config'] !== []) {
    ini_set('error_log', ($GLOBALS['wasla_config']['app']['log_path'] ?? sys_get_temp_dir()) . '/php-errors.log');
}
$installed = InstallLock::isInstalled();

if ($installed && $GLOBALS['wasla_config'] !== []) {
    Database::init($GLOBALS['wasla_config']['db']);
    Settings::loadAll();
}
Session::start();
\App\Core\Response::sendSecurityHeaders();   // SEC-14: once, before any output

// ── W-15: POST larger than post_max_size empties $_POST (PHP drops it), so a
// big upload would otherwise surface as a misleading CSRF 403. Detect the
// signature and route back with the real message.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $_POST === [] && $_FILES === []) {
    $limit = ini_get('post_max_size');
    $bytes = (int) $limit;
    if (preg_match('/^(\d+)([KMG])$/i', (string) $limit, $m) === 1) {
        $bytes = (int) $m[1] * ['K' => 1024, 'M' => 1024 * 1024, 'G' => 1024 * 1024 * 1024][$m[2]];
    }
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($bytes > 0 && $contentLength > $bytes) {
        Session::flash(['type' => 'err', 'key' => 'val.upload.too_large']);
        // SEC-02: only bounce back to the same origin. Trusting an arbitrary
        // Referer here would turn this oversized-POST branch into an open redirect.
        $back = $_SERVER['HTTP_REFERER'] ?? null;
        $target = 'index.php';
        if (is_string($back)) {
            $parts = parse_url($back);
            $origin = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''));
            if (is_array($parts) && is_array($origin)
                && isset($parts['host'], $origin['host'])
                && strcasecmp((string) $parts['host'], (string) $origin['host']) === 0
                && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
                $scheme = strtolower((string) $parts['scheme']);
                $backPort = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
                $originPort = (int) ($origin['port'] ?? 80);
                if ($backPort === $originPort) {
                    $path = (string) ($parts['path'] ?? '');
                    if ($path !== '' && $path !== '/') {
                        $target = $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
                    }
                }
            }
        }
        $target = str_replace(["\r", "\n"], '', $target);
        if (!headers_sent()) {
            header('Location: ' . $target, true, 302);
        } else {
            // PHP's own "POST Content-Length exceeds" warning may already have
            // flushed output (display_errors on, dev php.ini) — render the
            // message inline so the user still gets the real reason.
            echo '<!DOCTYPE html><meta charset="utf-8"><title>' . htmlspecialchars(t('val.upload.too_large')) . '</title>'
                . '<div style="font-family:sans-serif;text-align:center;padding:4rem">'
                . '<p>' . htmlspecialchars(t('val.upload.too_large')) . '</p>'
                . '<p><a href="index.php">' . htmlspecialchars(t('nav.home')) . '</a></p></div>';
        }
        exit;
    }
}
