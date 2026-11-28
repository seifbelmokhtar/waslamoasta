<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lang — dictionary access (INTL-01: no hard-coded user-facing strings).
 * Phase 3 skeleton: returns the key with a visible marker when missing so
 * that gaps cannot pass unnoticed; Phase 4 keeps the same contract.
 */
final class Lang
{
    /** @var array<string,string>|null */
    private static ?array $lines = null;
    private static string $locale = 'ar';

    public static function locale(): string
    {
        return self::$locale;
    }

    public static function setLocale(string $locale): void
    {
        self::$locale = $locale === 'fr' ? 'fr' : 'ar';
        self::$lines = null;
    }

    public static function dir(): string
    {
        return self::$locale === 'ar' ? 'rtl' : 'ltr';
    }

    /** @phpstan-return array<string,string> */
    private static function lines(): array
    {
        if (self::$lines === null) {
            $file = dirname(__DIR__, 2) . '/lang/' . self::$locale . '.php';
            self::$lines = is_file($file) ? require $file : [];
        }
        return self::$lines;
    }

    public static function t(string $key): string
    {
        $lines = self::lines();
        if (isset($lines[$key])) {
            return $lines[$key];
        }
        // Visible failure (dev contract): missing key must never render blank
        return '⟦' . $key . '⟧';
    }
}
