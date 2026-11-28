<?php
declare(strict_types=1);

/**
 * tools/unlock.php — emergency unlock (audit fix W-08). CLI only.
 * Resets app.maintenance_mode to 0 and clears the login-failure window, so a
 * technical admin who is locked out by a misconfiguration can recover
 * without hand-editing SQL.
 * Run: php tools/unlock.php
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

$n1 = $pdo->exec("UPDATE system_settings SET setting_value = '0' WHERE setting_key = 'app.maintenance_mode'");
$n2 = $pdo->exec('DELETE FROM auth_attempts');
echo "maintenance_mode reset to 0 (rows: " . (int) $n1 . ")\n";
echo "auth_attempts cleared (rows: " . (int) $n2 . ")\n";
