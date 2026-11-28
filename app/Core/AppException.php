<?php
declare(strict_types=1);

namespace App\Core;

/**
 * AppException — carries a language key so user-facing errors stay
 * translated (INTL-01). Services throw it; controllers catch it and flash.
 */
final class AppException extends \RuntimeException
{
    public function __construct(public readonly string $langKey)
    {
        parent::__construct($langKey);
    }
}
