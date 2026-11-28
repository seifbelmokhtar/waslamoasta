<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Settings — cached access to system_settings with defaults.
 * Works before installation (defaults only) so Session can boot safely.
 */
final class Settings
{
    /** @var array<string,string>|null */
    private static ?array $cache = null;

    public static function loadAll(): void
    {
        try {
            $rows = Database::all('SELECT setting_key, setting_value FROM system_settings');
            self::$cache = [];
            foreach ($rows as $r) {
                self::$cache[(string) $r['setting_key']] = (string) $r['setting_value'];
            }
        } catch (\Throwable) {
            self::$cache = [];   // before install / during failures: defaults apply
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        if (self::$cache === null) {
            self::loadAll();
        }
        return self::$cache[$key] ?? $default;
    }

    public static function getInt(string $key, int $default): int
    {
        $v = self::get($key, '');
        return ($v !== '' && is_numeric($v)) ? (int) $v : $default;
    }
}
