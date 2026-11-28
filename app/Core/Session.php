<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Session — hardened cookie (SEC-06), inactivity timeout, flash messages.
 * Timeout uses the security.session_timeout_minutes setting when installed;
 * before installation the plain session works for the installer itself.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('wasla_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $timeout = (int) Settings::get('security.session_timeout_minutes', '30');
        $now = time();
        $last = $_SESSION['_last_activity'] ?? $now;
        if ($timeout > 0 && ($now - $last) > $timeout * 60) {
            self::destroy();
            self::start();
            $_SESSION['_flash'][] = ['type' => 'err', 'key' => 'val.session_expired'];
        }
        $_SESSION['_last_activity'] = $now;
    }

    public static function isHttps(): bool
    {
        // SEC-14: never trust a client-supplied X-Forwarded-Proto header — it
        // would let any caller force Secure cookies / HSTS on plain HTTP and
        // break sessions. A TLS-terminating proxy must set HTTPS or
        // REQUEST_SCHEME at the server level.
        return (($_SERVER['HTTPS'] ?? '') === 'on')
            || (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https');
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** @param array{type:string,key:string}|array{type:string,text:string} $item */
    public static function flash(array $item): void
    {
        $_SESSION['_flash'][] = $item;
    }

    /** @return list<array<string,string>> */
    public static function takeFlash(): array
    {
        $items = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $items;
    }
}
