<?php
declare(strict_types=1);

namespace App\Core;

/** InstallLock — installer lifecycle guard (D9): self-locks after success. */
final class InstallLock
{
    private static function path(): string
    {
        return $GLOBALS['wasla_config']['app']['lock_path'] ?? (dirname(__DIR__, 2) . '/storage/installed.lock');
    }

    public static function isInstalled(): bool
    {
        // Container deployments declare installation through an env flag
        // because the local filesystem is ephemeral.
        if (getenv('WASLA_INSTALLED') === '1') {
            return true;
        }
        return is_file(self::path());
    }

    public static function mark(): void
    {
        // W-03: the lock is mandatory — a failed write must abort the
        // installation instead of leaving an open installer.
        if (@file_put_contents(self::path(), 'installed at ' . date('c') . "\n") === false) {
            throw new \RuntimeException('cannot write install lock (storage/ not writable)');
        }
    }
}
