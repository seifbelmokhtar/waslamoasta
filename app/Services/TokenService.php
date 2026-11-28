<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Settings;

/**
 * TokenService — secure tracking credentials (TRK-02..06, BR-07/08).
 * Plaintext secrets are shown once; only SHA-256 hashes are stored (ADR-0013).
 */
final class TokenService
{
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';   // no 0/O/1/I/L

    /** Issue a fresh secret for an entity, revoking any previous one (TRK-04). */
    public static function issue(string $entityType, int $entityId, string $reference): string
    {
        $length = Settings::getInt('tracking.secret_length', 26);
        $secret = self::randomSecret($length);

        Database::run(
            'UPDATE reference_tokens SET revoked_at = NOW()
             WHERE entity_type = ? AND entity_id = ? AND revoked_at IS NULL',
            [$entityType, $entityId]
        );
        Database::run(
            'INSERT INTO reference_tokens (entity_type, entity_id, reference, secret_hash)
             VALUES (?,?,?,?)',
            [$entityType, $entityId, $reference, hash('sha256', $secret)]
        );
        return $secret;
    }

    /**
     * Verify reference + secret. Uniform failure (TRK-06): every unsuccessful
     * path returns null with no distinction between causes.
     */
    public static function verify(string $reference, string $secret): ?array
    {
        $reference = strtoupper(trim($reference));
        $secret = strtoupper(trim($secret));   // W-27: pasted lowercase secrets work
        if (preg_match('/^WS-\d{4}-\d{6}$/', $reference) !== 1 || $secret === '') {
            return null;
        }
        // W-09: only the ACTIVE token answers — revoked rows keep their
        // reference for history but must never verify
        $row = Database::one(
            'SELECT id, entity_type, entity_id, secret_hash, revoked_at
             FROM reference_tokens WHERE reference = ? AND revoked_at IS NULL
             ORDER BY id DESC LIMIT 1',
            [$reference]
        );
        if ($row === null || $row['revoked_at'] !== null) {
            return null;
        }
        if (!hash_equals((string) $row['secret_hash'], hash('sha256', $secret))) {
            return null;
        }
        Database::run(
            'UPDATE reference_tokens SET last_accessed_at = NOW(), access_count = access_count + 1
             WHERE id = ?',
            [(int) $row['id']]
        );
        return ['entity_type' => (string) $row['entity_type'], 'entity_id' => (int) $row['entity_id']];
    }

    /** Reissue a new secret for an entity (TRK-04) after identity confirmation. */
    public static function reissue(string $entityType, int $entityId, string $reference): string
    {
        return self::issue($entityType, $entityId, $reference);
    }

    private static function randomSecret(int $length): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[random_int(0, $max)];
        }
        return $out;
    }
}
