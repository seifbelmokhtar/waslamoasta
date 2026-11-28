<?php
declare(strict_types=1);

namespace App\Core;

/**
 * CSRF — per-session rotating token (SEC-03).
 * All state-changing POST handlers MUST call validate() before side effects.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function validate(): bool
    {
        $sent = (string) ($_POST['_csrf'] ?? '');
        $known = (string) ($_SESSION['_csrf'] ?? '');
        return $known !== '' && $sent !== '' && hash_equals($known, $sent);
    }

    /** Validate or fail the request with 403 + security log. */
    public static function guard(): void
    {
        if (self::validate()) {
            return;
        }
        Logger::security('csrf.invalid', 'warning', ['ip' => Client::ip()]);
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
