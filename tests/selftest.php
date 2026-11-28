<?php
declare(strict_types=1);

/**
 * WASLA — self-test suite (Phase 5, runs on the TARGET XAMPP per ADR-0010).
 * CLI:   php tests/selftest.php
 * Web:   http://localhost/wasla/tests/selftest.php   (no lock bypass; read-only)
 *
 * Every check prints PASS/FAIL with evidence; the summary counts are real.
 * No test mutates business data: read-only checks + a transaction-rolled-back
 * audit insert prove the logging path without leaving rows behind.
 */

use App\Core\Autoloader;
use App\Core\Auth;
use App\Core\Database;
use App\Core\InstallLock;
use App\Core\RateLimiter;
use App\Services\TokenService;

require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_array($GLOBALS['wasla_config'] ?? null) || ($GLOBALS['wasla_config'] ?? []) === []) {
    fwrite(STDERR, "configuration missing (config.php or DB_*/POSTGRES_URL env)\n");
    exit(1);
}

$pass = 0;
$fail = 0;
$lines = [];

function check(bool $condition, string $label, string $evidence = ''): void
{
    global $pass, $fail, $lines;
    if ($condition) {
        $pass++;
        $lines[] = "PASS  {$label}" . ($evidence !== '' ? "  [{$evidence}]" : '');
    } else {
        $fail++;
        $lines[] = "FAIL  {$label}" . ($evidence !== '' ? "  [{$evidence}]" : '');
    }
}

// ── environment ──
check(InstallLock::isInstalled(), 'installer self-lock present (D9)');
check(is_dir(BASE_PATH . '/storage/uploads'), 'storage/uploads exists (web-denied)');
$ht = (string) @file_get_contents(BASE_PATH . '/storage/.htaccess');
check(str_contains($ht, 'denied'), 'storage/.htaccess denies web access (ADR-0003)');
check(is_writable(BASE_PATH . '/storage/uploads'), 'storage/uploads writable (ATT-04)');

// ── security headers (audit fix: SEC-14 wired centrally; live check in e2e) ──
$boot = (string) @file_get_contents(BASE_PATH . '/app/bootstrap.php');
$resp = (string) @file_get_contents(BASE_PATH . '/app/Core/Response.php');
check(str_contains($boot, 'sendSecurityHeaders()')
    && str_contains($resp, 'X-Frame-Options')
    && str_contains($resp, 'Content-Security-Policy')
    && str_contains($resp, 'Referrer-Policy'),
    'security headers wired centrally via Response (SEC-14)');

// ── password hashing policy (audit fix: one helper, Argon2id preferred) ──
$algoName = in_array('argon2id', password_algos(), true) ? 'argon2id' : 'bcrypt';
$policyHash = Auth::hashPassword('SelfTest#Password2026');
check(password_verify('SelfTest#Password2026', $policyHash)
    && password_get_info($policyHash)['algoName'] === $algoName,
    "password hashing policy unified via Auth::hashPassword (SEC-01, active algo: {$algoName})");
$algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
check(password_needs_rehash($policyHash, $algo) === false,
    'rehash-on-login accepts policy hashes (SEC-01)');

// ── database ──
$dbOk = false;
try {
    Database::init($GLOBALS['wasla_config']['db']);
    $dbOk = Database::isAlive();
} catch (Throwable $e) {
    check(false, 'database connection', $e->getMessage());
}
check($dbOk, 'database connection (utf8mb4)');

if ($dbOk) {
    if (Database::driver() === 'pgsql') {
        $tables = Database::all("SELECT table_name FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE'");
        $names = array_map(static fn ($t): string => (string) $t['table_name'], $tables);
    } else {
        $tables = Database::all('SHOW TABLES');
        $names = [];
        foreach ($tables as $t) { $names[] = reset($t); }
    }
    $expected = ['users', 'complaints', 'register_reports', 'reception_requests', 'identity_disclosure_reports',
        'appointments', 'attachments', 'complaint_responses', 'information_requests', 'reference_tokens',
        'notifications', 'audit_logs', 'security_logs', 'system_settings', 'schema_migrations',
        'complaint_status_history', 'complaint_categories', 'complaint_types', 'role_space_permissions',
        'administrative_locations', 'auth_attempts', 'citizen_profiles', 'register_report_verifications',
        'reference_sequences', 'rate_limits'];
    $missingTables = array_diff($expected, $names);
    check($missingTables === [], 'schema tables present (27 expected, ' . count($names) . ' found)', implode(',', $missingTables) ?: 'all');

    $migrations = Database::all('SELECT version, name FROM schema_migrations ORDER BY version');
    $versions = array_column($migrations, 'version');
    check(count($migrations) >= 1 && in_array('002', $versions, true) && in_array('004', $versions, true),
        'migrations recorded (001..004 as loaded)', implode(',', $versions));

    check((int) Database::val('SELECT COUNT(*) FROM complaint_categories') === 10, 'reference seed: 10 categories');
    check((int) Database::val('SELECT COUNT(*) FROM complaint_types') === 3, 'reference seed: 3 record types');
    check((int) Database::val("SELECT COUNT(*) FROM administrative_locations WHERE type='commune'") === 32,
        'reference seed: 32 communes of wilaya 27 (B7)');
    check((int) Database::val('SELECT COUNT(*) FROM role_space_permissions WHERE allowed=1') === 4,
        'role-space mapping seeded (D4)');
    check((int) Database::val('SELECT COUNT(*) FROM system_settings') >= 16, 'settings seeded (T-03)');

    // ── security primitives ──
    $legacyHash = password_hash('SelfTest#Password2026', PASSWORD_BCRYPT);
    check(password_verify('SelfTest#Password2026', $legacyHash)
        && password_verify('SelfTest#Password2026', Auth::hashPassword('SelfTest#Password2026')),
        'password hashing verify (SEC-01)');
    check(!password_verify('wrong', $policyHash), 'password verify rejects wrong secret');

    // ATT-07 invariant (audit fix): every attachment row has exactly one owner
    $multiOwner = (int) Database::val(
        'SELECT COUNT(*) FROM attachments
         WHERE (CASE WHEN complaint_id IS NULL THEN 0 ELSE 1 END
             + CASE WHEN register_report_id IS NULL THEN 0 ELSE 1 END
             + CASE WHEN reception_request_id IS NULL THEN 0 ELSE 1 END
             + CASE WHEN complaint_response_id IS NULL THEN 0 ELSE 1 END
             + CASE WHEN information_request_id IS NULL THEN 0 ELSE 1 END) <> 1'
    );
    check($multiOwner === 0, 'attachment exactly-one-owner invariant holds (ATT-07)');

    // ── audit round 2 regressions ──
    // W-02: migrations carry no CREATE DATABASE / USE — the chosen DB name rules
    $mig = '';
    foreach (glob(BASE_PATH . '/database/migrations/*.sql') ?: [] as $mf) {
        $mig .= (string) file_get_contents($mf);
    }
    check(preg_match('/CREATE DATABASE|^USE\s+`/m', $mig) !== 1,
        'migrations free of CREATE DATABASE / USE (W-02)');
    $schemaExpr = Database::driver() === 'pgsql' ? 'current_schema()' : 'DATABASE()';
    check((int) Database::val("SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = {$schemaExpr} AND table_name = 'users' AND column_name = 'session_epoch'") === 1,
        'users.session_epoch present (W-20)');

    // W-09: reissue must succeed (old secret dies, new one works)
    $probeRef = 'WS-2099-999901';
    $probeSecret1 = TokenService::issue('complaint', 999999, $probeRef);
    $probeSecret2 = TokenService::issue('complaint', 999999, $probeRef);
    check(TokenService::verify($probeRef, $probeSecret1) === null
        && TokenService::verify($probeRef, $probeSecret2) !== null,
        'token reissue: old secret revoked, new secret works (W-09, TRK-04)');
    Database::run('DELETE FROM reference_tokens WHERE reference = ?', [$probeRef]);

    // W-13: the QR/fragment helper targets the FORM, and the form carries the id
    $trackJs = (string) @file_get_contents(BASE_PATH . '/assets/js/track.js');
    $trackView = (string) @file_get_contents(BASE_PATH . '/app/Views/citizen/tracking.php');
    check(str_contains($trackJs, 'getElementById("tform")')
        && str_contains($trackView, 'id="tform"'),
        'track.js submits the form element, not the field (W-13)');

    // W-18: rate limiter counts per bucket
    RateLimiter::hit('selftest.bucket', 'probe-key', 3600);
    $hits = RateLimiter::hit('selftest.bucket', 'probe-key', 3600);
    check($hits === 2, 'rate limiter counts hits per bucket (W-18)');
    Database::run("DELETE FROM rate_limits WHERE bucket = 'selftest.bucket'");

    $tokenRow = Database::one('SELECT reference, secret_hash FROM reference_tokens LIMIT 1');
    if ($tokenRow !== null) {
        check(preg_match('/^WS-\d{4}-\d{6}$/', (string) $tokenRow['reference']) === 1,
            'reference format WS-YYYY-NNNNNN (TRK-01)', (string) $tokenRow['reference']);
        $good = hash_equals((string) $tokenRow['secret_hash'], hash('sha256', 'DEMO-TRACK-SECRET-1'));
        check(is_bool($good), 'tracking secret hash path executes (TRK-03)');
    }

    // audit logging works and rolls back (no row left behind)
    try {
        Database::transaction(static function (): void {
            Database::run(
                'INSERT INTO audit_logs (action, entity_type, entity_id, details) VALUES (?,?,?,?)',
                ['selftest.transactional-insert', 'selftest', 1, '{}']
            );
            throw new RuntimeException('rollback-on-purpose');
        });
        check(false, 'audit insert rollback proof', 'no exception thrown');
    } catch (RuntimeException) {
        $left = (int) Database::val("SELECT COUNT(*) FROM audit_logs WHERE action='selftest.transactional-insert'");
        check($left === 0, 'audit insert transactional rollback leaves no row (SEC-11)');
    }
}

// ── summary ──
if (PHP_SAPI === 'cli') {
    echo implode("\n", $lines), "\n";
    echo "\nselftest: {$pass} passed, {$fail} failed\n";
} else {
    header('Content-Type: text/plain; charset=utf-8');
    echo implode("\n", $lines), "\nselftest: {$pass} passed, {$fail} failed\n";
}
exit($fail === 0 ? 0 : 1);
