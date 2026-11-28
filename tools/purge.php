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
require $base . '/app/bootstrap.php';
if (($GLOBALS['wasla_config'] ?? []) === []) {
    fwrite(STDERR, "configuration missing (config.php or DB_*/POSTGRES_URL env)\n");
    exit(2);
}
$pdo = App\Core\Database::pdo();

$setting = static function (string $key, int $default) use ($pdo): int {
    $v = $pdo->query('SELECT setting_value FROM system_settings WHERE setting_key = ' . $pdo->quote($key))->fetchColumn();
    return is_string($v) && ctype_digit($v) ? (int) $v : $default;
};

$days = $setting('retention.auth_attempts_days', 90);
$months = $setting('retention.log_months', 12);

$pg = App\Core\Database::driver() === 'pgsql';
if ($pg) {
    $d = (int) $days; $m = (int) $months;
    $pdo->exec("DELETE FROM auth_attempts WHERE attempted_at < (NOW() - INTERVAL '$d days')");
    $pdo->exec("DELETE FROM audit_logs WHERE created_at < (NOW() - INTERVAL '$m months')");
    $pdo->exec("DELETE FROM security_logs WHERE created_at < (NOW() - INTERVAL '$m months')");
    $n4 = $pdo->exec("DELETE FROM rate_limits WHERE window_start < (NOW() - INTERVAL '1 day')");
} else {
    $pdo->prepare('DELETE FROM auth_attempts WHERE attempted_at < (NOW() - INTERVAL ? DAY)')->execute([$days]);
    $pdo->prepare('DELETE FROM audit_logs WHERE created_at < (NOW() - INTERVAL ? MONTH)')->execute([$months]);
    $pdo->prepare('DELETE FROM security_logs WHERE created_at < (NOW() - INTERVAL ? MONTH)')->execute([$months]);
    $n4 = $pdo->exec('DELETE FROM rate_limits WHERE window_start < (NOW() - INTERVAL 1 DAY)');
}
echo 'auth_attempts purged (> ' . $days . " days): ok\n";
echo 'audit_logs purged (> ' . $months . " months): ok\n";
echo 'security_logs purged (> ' . $months . " months): ok\n";
echo 'stale rate_limits windows removed (rows: ' . (int) $n4 . ")\n";
