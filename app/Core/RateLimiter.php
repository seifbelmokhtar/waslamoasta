<?php
declare(strict_types=1);

namespace App\Core;

/**
 * RateLimiter — generic fixed-window flood guard (W-18).
 * Buckets live in rate_limits (migration 004); the key is stored hashed so
 * the table holds no personal data. Failure of the limiter itself fails OPEN
 * here (unlike the login limiter): a broken counter table must not take the
 * whole public surface down; the login path keeps its fail-closed behaviour.
 */
final class RateLimiter
{
    /** Count one hit for <bucket,key> in the current fixed window. */
    public static function hit(string $bucket, string $key, int $windowSeconds): int
    {
        $aligned = date('Y-m-d H:i:s', (int) (floor(time() / max(1, $windowSeconds)) * $windowSeconds));
        try {
            $upsert = Database::driver() === 'pgsql'
                ? 'INSERT INTO rate_limits (bucket, key_hash, window_start, hits)
                   VALUES (?, ?, ?, 1)
                   ON CONFLICT (bucket, key_hash, window_start) DO UPDATE SET hits = rate_limits.hits + 1'
                : 'INSERT INTO rate_limits (bucket, key_hash, window_start, hits)
                   VALUES (?, ?, ?, 1)
                   ON DUPLICATE KEY UPDATE hits = hits + 1';
            Database::run($upsert, [$bucket, hash('sha256', $key), $aligned]);
            return (int) (Database::val(
                'SELECT hits FROM rate_limits WHERE bucket = ? AND key_hash = ? AND window_start = ?',
                [$bucket, hash('sha256', $key), $aligned]
            ) ?? 0);
        } catch (\Throwable) {
            return 0;   // fail open for the public surface (see class doc)
        }
    }

    /** True while the caller stays under <max> hits per <windowSeconds>. */
    public static function allow(string $bucket, string $key, int $max, int $windowSeconds): bool
    {
        return self::hit($bucket, $key, $windowSeconds) <= $max;
    }
}
