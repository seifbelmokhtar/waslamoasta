<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Response helpers — central security headers (SEC-14) and redirections.
 * Headers are emitted once from bootstrap, before any output. The CSP is
 * strict on scripts ('self' only: all JS is bundled, no inline handlers);
 * inline style attributes of the templates are tolerated via 'unsafe-inline'
 * on the style directive only.
 */
final class Response
{
    public static function redirect(string $url): never
    {
        header('Location: ' . $url, true, 302);
        exit;
    }

    /** SEC-14: send the security header set for every response. */
    public static function sendSecurityHeaders(): void
    {
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Content-Security-Policy: default-src \'self\'; script-src \'self\'; '
            . 'style-src \'self\' \'unsafe-inline\'; img-src \'self\' data:; '
            . 'object-src \'none\'; base-uri \'self\'; form-action \'self\'; frame-ancestors \'none\'');
        // C-08 capture needs camera/microphone on the same origin only.
        header('Permissions-Policy: camera=(self), microphone=(self), geolocation=()');
        // HSTS is only meaningful over TLS (the target XAMPP serves plain HTTP;
        // the header activates automatically when TLS terminates the request).
        if (Session::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
