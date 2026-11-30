<?php
declare(strict_types=1);

namespace App\Core;

/**
 * FormState — one-shot per-field errors, old input and wizard step.
 * Stored in the PHP session by controllers and cleared by layouts after render.
 */
final class FormState
{
    private const KEY = 'wasla.form_state';

    /** @return array{errors:list<array{field:string,key:string}>,old:array<string,mixed>,step:int} */
    private static function &state(): array
    {
        if (!isset($_SESSION[self::KEY]) || !is_array($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = ['errors' => [], 'old' => [], 'step' => 0];
        }
        return $_SESSION[self::KEY];
    }

    /** @param list<array{field:string,key:string}> $errors */
    public static function setErrors(array $errors): void
    {
        $s = &self::state();
        $s['errors'] = $errors;
    }

    /** @param array<string,mixed> $old */
    public static function setOld(array $old): void
    {
        $s = &self::state();
        $clean = [];
        foreach ($old as $key => $value) {
            if (preg_match('/(password|secret|_csrf|voice|token)/i', (string) $key) === 1) { continue; }
            $clean[$key] = is_string($value) ? trim($value) : $value;
        }
        $s['old'] = $clean;
    }

    public static function setStep(int $step): void
    {
        $s = &self::state();
        $s['step'] = max(0, $step);
    }

    /** @return list<array{field:string,key:string}> */
    public static function errors(?string $field = null): array
    {
        $errors = self::state()['errors'] ?? [];
        if ($field === null) { return $errors; }
        return array_values(array_filter(
            $errors,
            static fn (array $e): bool => ($e['field'] ?? '') === $field
        ));
    }

    public static function old(string $field): ?string
    {
        if (preg_match('/(password|secret|_csrf|voice|token)/i', $field) === 1) { return null; }
        $value = self::state()['old'][$field] ?? null;
        return is_scalar($value) ? (string) $value : null;
    }

    /** @return array<string,mixed> */
    public static function allOld(): array
    {
        $out = [];
        foreach (self::state()['old'] ?? [] as $key => $value) {
            if (preg_match('/(password|secret|_csrf|voice|token)/i', (string) $key) === 1) { continue; }
            $out[$key] = is_scalar($value) ? (string) $value : $value;
        }
        return $out;
    }

    public static function step(): int
    {
        return (int) (self::state()['step'] ?? 0);
    }

    public static function clear(): void
    {
        unset($_SESSION[self::KEY]);
    }
}
