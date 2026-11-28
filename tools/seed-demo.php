<?php
declare(strict_types=1);

/**
 * tools/seed-demo.php — OPTIONAL development helper (audit fix W-01).
 * The shipped 003_demo_data.sql contains NO usable passwords (sentinel
 * hashes). This script assigns fresh RANDOM passwords to the three demo
 * accounts, prints them ONCE, and writes them to storage/demo-credentials.txt
 * (mode 0600) so the local evidence harness can log in.
 * CLI only. Never run this on a real deployment.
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

function random_password(): string
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789#%!';
    $out = '';
    for ($i = 0; $i < 16; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

$accounts = [
    'tech.admin@demo.local' => 'Demo Technical Administrator',
    'mediateur@demo.local' => 'Demo Mediateur',
    'citizen@demo.local' => 'Demo Citizen',
];

$lines = [];
foreach ($accounts as $email => $label) {
    $pass = random_password();
    $q = $pdo->prepare('UPDATE users SET password_hash = ? WHERE email = ? AND role != \'technical_admin\' OR (email = ? AND role = \'technical_admin\')');
    $q->execute([\App\Core\Auth::hashPassword($pass), $email, $email]);
    if ($q->rowCount() !== 1) {
        fwrite(STDERR, "demo account not found: $email (is 003 loaded?)\n");
        exit(1);
    }
    $lines[] = "$email  $pass  ($label)";
}

$out = $base . '/storage/demo-credentials.txt';
file_put_contents($out, implode("\n", $lines) . "\n");
chmod($out, 0600);

echo "Demo credentials (printed once, stored in storage/demo-credentials.txt):\n";
foreach ($lines as $l) {
    echo "  $l\n";
}
