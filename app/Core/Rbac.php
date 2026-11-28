<?php
declare(strict_types=1);

namespace App\Core;

/**
 * RBAC — role-to-space authorization from role_space_permissions (ADR-0004).
 * Deny by default: a missing row means no access (SEC-08).
 */
final class Rbac
{
    /** @var array<string,bool>|null */
    private static ?array $map = null;

    public static function role(): ?string
    {
        $role = Session::get('role');
        return is_string($role) ? $role : null;
    }

    public static function userId(): ?int
    {
        $id = Session::get('user_id');
        return is_int($id) ? $id : null;
    }

    public static function isGuest(): bool
    {
        return self::userId() === null;
    }

    /** @phpstan-impure */
    public static function can(string $space): bool
    {
        $uid = self::userId();
        if ($uid === null) {
            return false;
        }
        $role = self::role();
        if ($role === null) {
            return false;
        }
        if (self::$map === null) {
            self::$map = [];
            try {
                foreach (Database::all(
                    'SELECT role, space, allowed FROM role_space_permissions WHERE allowed = 1'
                ) as $row) {
                    self::$map[$row['role'] . ':' . $row['space']] = true;
                }
            } catch (\Throwable) {
                self::$map = [];   // deny everything on failure
            }
        }
        return isset(self::$map[$role . ':' . $space]);
    }

    /**
     * Per-request account validation (SEC-06/SEC-08): a disabled account or a
     * changed role must not keep an old session alive. One PK lookup per
     * authenticated request; result cached for the request lifetime.
     */
    public static function requireActiveUser(): void
    {
        static $verified = false;
        if ($verified) {
            return;
        }
        $uid = self::userId();
        $role = self::role();
        $row = null;
        try {
            $row = $uid !== null
                ? Database::one('SELECT role, status, session_epoch FROM users WHERE id = ?', [$uid])
                : null;
        } catch (\Throwable) {
            $row = null;   // database unreachable → fail closed
        }
        if ($row === null || $row['status'] !== 'active'
            || ($role !== null && (string) $row['role'] !== $role)
            || (int) Session::get('session_epoch', -1) !== (int) $row['session_epoch']) {
            Logger::security('account.invalidated', 'warning', [
                'user_id' => $uid, 'ip' => Client::ip(),
            ]);
            Session::destroy();
            Session::start();
            Session::flash(['type' => 'err', 'key' => 'val.session_expired']);
            Response::redirect(url('login'));
        }
        $verified = true;
    }

    /** Enforce access; guests go to login, others get 403. Exits on denial. */
    public static function requireSpace(string $space): void
    {
        if (self::isGuest()) {
            Session::set('intended_route', (string) ($_GET['r'] ?? ''));
            Response::redirect(url('login'));
        }
        self::requireActiveUser();
        if (!self::can($space)) {
            Logger::security('authz.denied', 'warning', [
                'space' => $space,
                'role'  => self::role(),
                'ip'    => Client::ip(),
            ]);
            http_response_code(403);
            View::render('citizen', 'error', [
                'routeKey'  => 'error/403',
                'space'     => 'citizen',
                'pageTitle' => t('c.error.title'),
                'errorCode' => '403',
            ]);
            exit;
        }
    }
}
