<?php
declare(strict_types=1);

namespace App\Core;

/**
 * ValidationException — carries every field error plus the raw old input so
 * controllers can restore the form and render errors next to their fields.
 */
final class ValidationException extends \RuntimeException
{
    /** @param list<array{field:string,key:string}> $errors */
    public function __construct(
        public readonly array $errors,
        public readonly array $old
    ) {
        parent::__construct('validation.failed');
    }
}
