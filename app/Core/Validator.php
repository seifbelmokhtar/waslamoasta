<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validator — rule-string validation with translated messages (INTL-01).
 * Rules: required|email|min:N|max:N|int|date|in:a,b|ref|commune
 */
final class Validator
{
    /** @var array<string,string> field => message lang key */
    private array $errors = [];

    /**
     * @param array<string,mixed>  $input
     * @param array<string,string> $rules
     * @return list<array{field:string,key:string}> empty when valid
     */
    public static function make(array $input, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = $input[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $isEmpty = $value === null || $value === '';

            foreach (explode('|', $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                switch ($name) {
                    case 'required':
                        if ($isEmpty) {
                            $errors[] = ['field' => $field, 'key' => 'val.required'];
                        }
                        break;
                    case 'email':
                        if (!$isEmpty && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = ['field' => $field, 'key' => 'val.email'];
                        }
                        break;
                    case 'min':
                        if (!$isEmpty && mb_strlen((string) $value) < (int) $arg) {
                            $errors[] = ['field' => $field, 'key' => 'val.min'];
                        }
                        break;
                    case 'max':
                        if (!$isEmpty && mb_strlen((string) $value) > (int) $arg) {
                            $errors[] = ['field' => $field, 'key' => 'val.max'];
                        }
                        break;
                    case 'int':
                        if (!$isEmpty && filter_var((string) $value, FILTER_VALIDATE_INT) === false) {
                            $errors[] = ['field' => $field, 'key' => 'val.int'];
                        }
                        break;
                    case 'date':
                        if (!$isEmpty && !self::isDate((string) $value)) {
                            $errors[] = ['field' => $field, 'key' => 'val.date'];
                        }
                        break;
                    case 'in':
                        $allowed = $arg === null ? [] : explode(',', $arg);
                        if (!$isEmpty && !in_array((string) $value, $allowed, true)) {
                            $errors[] = ['field' => $field, 'key' => 'val.in'];
                        }
                        break;
                    case 'ref':
                        if (!$isEmpty && preg_match('/^WS-\d{4}-\d{6}$/', (string) $value) !== 1) {
                            $errors[] = ['field' => $field, 'key' => 'val.ref_format'];
                        }
                        break;
                }
            }
        }
        return $errors;
    }

    public static function isDate(string $value): bool
    {
        $t = strtotime($value);
        return $t !== false && date('Y-m-d', $t) === $value;
    }

    /** @return array<string,mixed> only listed keys, trimmed strings, null when empty */
    public static function pick(array $input, array $fields): array
    {
        $out = [];
        foreach ($fields as $f) {
            $v = $input[$f] ?? null;
            $out[$f] = is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v;
        }
        return $out;
    }
}
