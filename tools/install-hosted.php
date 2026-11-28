<?php
declare(strict_types=1);

/**
 * One-time hosted installer for PostgreSQL (Neon / Vercel Marketplace).
 * Applies migrations 001, 002, 004 and 005 (never demo data) and creates the
 * first technical administrator from ADMIN_EMAIL / ADMIN_PASSWORD.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/Core/Autoloader.php';
App\Core\Autoloader::register();

$pgUrl = getenv('POSTGRES_URL_NON_POOLING');
if ($pgUrl === false || $pgUrl === '') {
    $pgUrl = getenv('POSTGRES_URL');
}
$email = strtolower(trim((string) (getenv('ADMIN_EMAIL') ?: '')));
$password = (string) (getenv('ADMIN_PASSWORD') ?: '');

if ($pgUrl === false || $pgUrl === '') {
    fwrite(STDERR, "Missing environment variable: POSTGRES_URL\n");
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

$u = parse_url($pgUrl);
$query = [];
parse_str((string) ($u['query'] ?? ''), $query);
$pgHost = (string) ($u['host'] ?? '');
$endpoint = explode('.', $pgHost)[0];
$dsn = sprintf(
    "pgsql:host=%s;port=%s;dbname=%s;sslmode=%s;options='%s'",
    $pgHost,
    (string) ($u['port'] ?? '5432'),
    ltrim((string) ($u['path'] ?? ''), '/'),
    (string) ($query['sslmode'] ?? 'require'),
    str_replace(["'", ';'], ["\\'", '\\;'], (string) ($query['options'] ?? ('endpoint=' . $endpoint)))
);

try {
    $pdo = new PDO($dsn, (string) ($u['user'] ?? ''), (string) ($u['pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);

    $hasLedger = (bool) $pdo->query(
        "SELECT 1 FROM information_schema.tables WHERE table_schema='public' AND table_name='schema_migrations'"
    )->fetchColumn();
    $known = [];
    if ($hasLedger) {
        $known = array_map('strval', $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN));
    }

    foreach (['001_initial_schema.sql', '002_reference_seed.sql', '004_audit_hardening.sql', '005_digital_services.sql'] as $file) {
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

    $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, role, full_name, status) VALUES (?,?, \'technical_admin\', \'Technical Administrator\', \'active\') ON CONFLICT (email) DO NOTHING');
    $stmt->execute([$email, App\Core\Auth::hashPassword($password)]);
    fwrite(STDOUT, $stmt->rowCount() > 0 ? "Created administrator: {$email}\n" : "Administrator already exists.\n");

    $tables = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='public'")->fetchColumn();
    fwrite(STDOUT, "Hosted installation complete. Tables: {$tables}\n");
} catch (Throwable $e) {
    fwrite(STDERR, 'Installation failed: ' . $e->getMessage() . "\n");
    exit(1);
}
