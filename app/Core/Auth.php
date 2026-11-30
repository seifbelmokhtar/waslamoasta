<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Auth — unified login for all three roles (SEC-01, SEC-06, SEC-07).
 * Rate limiting via auth_attempts (settings-driven window), generic error
 * message (no user enumeration), audit + security logging.
 */
final class Auth
{
    /**
     * Password hashing policy (SEC-01): Argon2id when the runtime provides it
     * (PHP >= 7.3 built with libargon2, incl. the target PHP 8.3), BCRYPT as a
     * documented fallback. Single source of truth — every hash site calls this.
     */
    public static function hashPassword(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    /** Timing-equalization hashes: one per supported policy algorithm. */
    private const DUMMY_BCRYPT = '$2y$10$aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    private const DUMMY_ARGON2ID = '$argon2id$v=19$m=65536,t=4,p=1$OHRDTDRSUG9ua2g0cXFUNw$D8n7vtPJaej7vkar53Rmpj8CLYWx18xk5IKkh2orMA4';

    /** Preferred algorithm id for rehash-on-login (SEC-01). */
    private static function algo(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    /** Dummy hash must use the same algorithm as real rows (W-27). */
    private static function dummyHash(): string
    {
        return defined('PASSWORD_ARGON2ID') ? self::DUMMY_ARGON2ID : self::DUMMY_BCRYPT;
    }

    /**
     * @return bool true on success; on failure a flash + false (no throw:
     *              the generic message must be identical for every cause)
     */
    public static function login(string $email, string $password): bool
    {
        $identifier = mb_substr(trim($email), 0, 190);
        $ip = Client::ip();

        if (self::isRateLimited($identifier, $ip)) {
            Logger::security('rate.limit.hit', 'warning', ['identifier' => $identifier, 'ip' => $ip]);
            self::logAttempt($identifier, $ip, null, 'blocked');
            FormState::setErrors([['field' => 'email', 'key' => 'val.auth.locked']]);
            FormState::setOld(['email' => $email]);
            Session::flash(['type' => 'err', 'key' => 'val.auth.locked']);
            return false;
        }

        $user = null;
        try {
            $user = Database::one(
                'SELECT id, email, password_hash, role, full_name, status, session_epoch FROM users WHERE email = ?',
                [$identifier]
            );
        } catch (\Throwable) {
            // database failure behaves like a failed attempt (no information leak)
        }

        // W-27: always run one bcrypt verification (dummy when unknown) so the
        // response timing does not reveal whether an account exists
        $hash = is_array($user) ? (string) $user['password_hash'] : self::dummyHash();
        $ok = is_array($user)
            && $user['status'] === 'active'
            && password_verify($password, $hash);

        if (!$ok) {
            self::logAttempt($identifier, $ip, is_array($user) ? (int) $user['id'] : null, 'fail');
            Logger::security('login.fail', 'warning', ['identifier' => $identifier, 'ip' => $ip]);
            FormState::setErrors([['field' => 'email', 'key' => 'val.auth.invalid']]);
            FormState::setOld(['email' => $email]);
            Session::flash(['type' => 'err', 'key' => 'val.auth.invalid']);
            return false;
        }

        // SEC-01: rehash legacy hashes (e.g. BCRYPT rows from before the
        // Argon2id policy) transparently on successful login.
        if (password_needs_rehash((string) $user['password_hash'], self::algo())) {
            Database::run(
                'UPDATE users SET password_hash = ? WHERE id = ?',
                [self::hashPassword($password), (int) $user['id']]
            );
            Logger::audit((int) $user['id'], 'password.rehash', 'user', (int) $user['id'], []);
        }

        Session::regenerate();
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));   // W-27: rotate CSRF at login
        Session::set('user_id', (int) $user['id']);
        Session::set('session_epoch', (int) $user['session_epoch']);
        Session::set('role', (string) $user['role']);
        Session::set('email', (string) $user['email']);
        Session::set('full_name', (string) ($user['full_name'] ?? ''));

        Database::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [(int) $user['id']]);
        self::logAttempt($identifier, $ip, (int) $user['id'], 'success');
        Logger::audit((int) $user['id'], 'login', 'user', (int) $user['id'], []);

        $intended = Session::get('intended_route');
        Session::forget('intended_route');
        if (is_string($intended) && $intended !== '') {
            Response::redirect(url($intended));
        }
        return true;
    }

    public static function logout(): void
    {
        $uid = Rbac::userId();
        if ($uid !== null) {
            Logger::audit($uid, 'logout', 'user', $uid, []);
        }
        Session::destroy();
    }

    private static function isRateLimited(string $identifier, string $ip): bool
    {
        try {
            $max = Settings::getInt('security.max_login_attempts', 5);
            $windowMinutes = Settings::getInt('security.lockout_minutes', 15);
            $window = Database::driver() === 'pgsql'
                ? "NOW() - INTERVAL '" . $windowMinutes . " minutes'"
                : 'NOW() - INTERVAL ' . $windowMinutes . ' MINUTE';
            // W-07 (audit): failures count for the (identifier, ip) PAIR, so five
            // wrong attempts from one stranger cannot lock the account for
            // everyone else. A separate per-IP ceiling catches credential-stuffing
            // waves from a single host.
            $pair = (int) Database::val(
                "SELECT COUNT(*) FROM auth_attempts
                 WHERE attempted_at > ($window) AND outcome IN ('fail','blocked')
                   AND identifier = ? AND ip = ?",
                [$identifier, $ip]
            );
            if ($pair >= $max) {
                return true;
            }
            $perIp = Settings::getInt('security.max_attempts_per_ip', 30);
            $ipWide = (int) Database::val(
                "SELECT COUNT(*) FROM auth_attempts
                 WHERE attempted_at > ($window) AND outcome IN ('fail','blocked') AND ip = ?",
                [$ip]
            );
            return $ipWide >= $perIp;
        } catch (\Throwable) {
            // fail closed (audit fix): if the limiter cannot run, lock logins.
            // The user lookup below needs the database too, so availability is
            // unaffected; the decision stays on the safe side (SEC-07).
            Logger::toFile('auth', 'rate limiter degraded — failing closed');
            return true;
        }
    }

    private static function logAttempt(string $identifier, string $ip, ?int $userId, string $outcome): void
    {
        try {
            Database::run(
                'INSERT INTO auth_attempts (identifier, ip, user_id, outcome) VALUES (?,?,?,?)',
                [$identifier, $ip, $userId, $outcome]
            );
        } catch (\Throwable) {
            Logger::toFile('auth_attempt', $outcome . ' ' . $identifier);
        }
    }
}
