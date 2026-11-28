<?php
declare(strict_types=1);

namespace App\Core;

/** Minimal class autoloader: App\* maps to app/ directories. */
final class Autoloader
{
    public static function register(): void
    {
        spl_autoload_register(static function (string $class): void {
            if (!str_starts_with($class, 'App\\')) {
                return;
            }
            $relative = substr($class, 4);                       // strip "App\"
            $file = dirname(__DIR__) . '/' . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require $file;
            }
        });
    }
}
