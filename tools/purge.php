<?php
declare(strict_types=1);

/**
 * tools/purge.php — retention enforcement (audit fix W-23). CLI only.
 * Applies the retention.* system settings that no other code touches:
 *   retention.auth_attempts_days  → auth_attempts rows older than N days
 *   retention.log_months          → audit_logs / security_logs older than N months
 * plus stale rate-limit windows (older than 1 day, housekeeping).
 * Schedule daily via cron / Windows Task Scheduler. Run: php tools/purge.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$base = dirname(__DIR__);
require $base . '/app/Core/Autoloader.php';
require $base . '/app/Core/helpers.php';
App\Core\Autoloader::register();
define('BASE_PATH', $base);
$GLOBALS['wasla_config'] = require $base . '/config/config.php';

$pdo = new PDO(
    'mysql:host=' . $GLOBALS['wasla_config']['db']['host']
    . ';port=' . $GLOBALS['wasla_config']['db']['port']
    . ';dbname=' . $GLOBALS['wasla_config']['db']['name'] . ';charset=utf8mb4',
    $GLOBALS['wasla_config']['db']['user'],
    $GLOBALS['wasla_config']['db']['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$setting = static function (string $key, int $default) use ($pdo): int {
    $v = $pdo->query('SELECT setting_value FROM system_settings WHERE setting_key = ' . $pdo->quote($key))->fetchColumn();
    return is_string($v) && ctype_digit($v) ? (int) $v : $default;
};

$days = $setting('retention.auth_attempts_days', 90);
$months = $setting('retention.log_months', 12);

$n1 = $pdo->prepare('DELETE FROM auth_attempts WHERE attempted_at < (NOW() - INTERVAL ? DAY)')->execute([$days]);
echo 'auth_attempts purged (> ' . $days . " days): ok\n";

$n2 = $pdo->prepare('DELETE FROM audit_logs WHERE created_at < (NOW() - INTERVAL ? MONTH)')->execute([$months]);
echo 'audit_logs purged (> ' . $months . " months): ok\n";

$n3 = $pdo->prepare('DELETE FROM security_logs WHERE created_at < (NOW() - INTERVAL ? MONTH)')->execute([$months]);
echo 'security_logs purged (> ' . $months . " months): ok\n";

$n4 = $pdo->exec('DELETE FROM rate_limits WHERE window_start < (NOW() - INTERVAL 1 DAY)');
echo 'stale rate_limits windows removed (rows: ' . (int) $n4 . ")\n";
