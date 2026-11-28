<?php
declare(strict_types=1);

namespace App\Core;

/** Client — safe request metadata for logging (never stored beyond logs). */
final class Client
{
    public static function ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public static function userAgent(): string
    {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        return mb_substr($ua, 0, 255);
    }

    /**
     * W-06: truncated IP for security logs — enough to correlate an attack
     * wave, too coarse to track an individual (IPv4 /24, IPv6 /48).
     */
    public static function ipPrefix(): string
    {
        $ip = self::ip();
        if (str_contains($ip, ':')) {
            $parts = explode(':', $ip);
            return implode(':', array_slice($parts, 0, 3)) . '::';
        }
        $parts = explode('.', $ip);
        return count($parts) === 4 ? implode('.', array_slice($parts, 0, 3)) . '.0' : $ip;
    }
}
