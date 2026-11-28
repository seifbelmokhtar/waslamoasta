<?php
declare(strict_types=1);

/**
 * One-time hosted installer for Vercel / container deployments.
 * Applies migrations 001, 002, 004 and 005 (never the demo migration 003)
 * and creates the first technical administrator from ADMIN_EMAIL / ADMIN_PASSWORD.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/Core/Autoloader.php';
App\Core\Autoloader::register();

$required = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'ADMIN_EMAIL', 'ADMIN_PASSWORD'];
foreach ($required as $key) {
    $value = getenv($key);
    if ($value === false || $value === '') {
        fwrite(STDERR, "Missing environment variable: {$key}\n");
        exit(2);
    }
}

$host = (string) getenv('DB_HOST');
$port = (string) (getenv('DB_PORT') ?: '3306');
$name = (string) getenv('DB_NAME');
$user = (string) getenv('DB_USER');
$pass = (string) getenv('DB_PASS');
$email = strtolower(trim((string) getenv('ADMIN_EMAIL')));
$password = (string) getenv('ADMIN_PASSWORD');

if (preg_match('/^[A-Za-z0-9_]{1,64}$/', $name) !== 1) {
    fwrite(STDERR, "DB_NAME must contain only letters, digits and underscores.\n");
    exit(2);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "ADMIN_EMAIL is not a valid email address.\n");
    exit(2);
}
if (strlen($password) < 12) {
    fwrite(STDERR, "ADMIN_PASSWORD must contain at least 12 characters.\n");
    exit(2);
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $pdo->exec('SET NAMES utf8mb4');

    $migrations = ['001_initial_schema.sql', '002_reference_seed.sql', '004_audit_hardening.sql', '005_digital_services.sql'];
    $known = [];
    $hasLedger = $pdo->query("SHOW TABLES LIKE 'schema_migrations'")->fetchColumn() !== false;
    if ($hasLedger) {
        $known = array_map('strval', $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN));
    }

    foreach ($migrations as $file) {
        $version = substr($file, 0, 3);
        if ($hasLedger && in_array($version, $known, true)) {
            fwrite(STDOUT, "Skipped {$version} (already applied)\n");
            continue;
        }
        $sql = file_get_contents(dirname(__DIR__) . '/database/migrations/' . $file);
        if ($sql === false) {
            throw new RuntimeException("Cannot read migration {$file}");
        }
        $pdo->exec($sql);
        fwrite(STDOUT, "Applied {$version}\n");
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetchColumn() === false) {
        $insert = $pdo->prepare(
            'INSERT INTO users (email, password_hash, role, full_name, status) VALUES (?,?, "technical_admin", "Technical Administrator", "active")'
        );
        $insert->execute([$email, App\Core\Auth::hashPassword($password)]);
        fwrite(STDOUT, "Created technical administrator: {$email}\n");
    } else {
        fwrite(STDOUT, "Administrator already exists; no account changed.\n");
    }

    fwrite(STDOUT, "Hosted installation complete. Ensure WASLA_INSTALLED=1 is set in Vercel.\n");
} catch (Throwable $e) {
    fwrite(STDERR, 'Installation failed: ' . $e->getMessage() . "\n");
    exit(1);
}
