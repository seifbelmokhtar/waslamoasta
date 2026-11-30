<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Core\Logger;
use App\Core\ValidationException;

/**
 * AccountService — citizen registration (C-02) and optional profile (C-12,
 * PR-01/PR-03: every profile field optional, purpose displayed in the UI).
 */
final class AccountService
{
    public static function registerCitizen(string $email, string $password, ?string $fullName): int
    {
        $email = trim(mb_strtolower($email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException([['field' => 'email', 'key' => 'val.email']], ['email' => $email]);
        }
        if (strlen($password) < 12) {
            throw new ValidationException([['field' => 'password', 'key' => 'val.password.min']], ['email' => $email]);
        }
        $exists = Database::val('SELECT 1 FROM users WHERE email = ?', [$email]);
        if ($exists !== null) {
            throw new ValidationException([['field' => 'email', 'key' => 'val.email.unique']], ['email' => $email]);
        }
        $id = Database::transaction(static function () use ($email, $password, $fullName): int {
            Database::run(
                'INSERT INTO users (email, password_hash, role, full_name) VALUES (?,?, \'citizen\', ?)',
                [$email, \App\Core\Auth::hashPassword($password), $fullName !== '' ? $fullName : null]
            );
            $uid = Database::lastId();
            Database::run('INSERT INTO citizen_profiles (user_id) VALUES (?)', [$uid]);
            return $uid;
        });
        Logger::audit($id, 'account.register', 'user', $id, []);
        return $id;
    }

    /** Update optional profile fields (PR-01: nothing mandatory). */
    public static function updateProfile(int $userId, array $input): void
    {
        $errors = \App\Core\Validator::make($input, [
            'nin' => 'max:30',
            'place_of_birth' => 'max:120',
            'phone' => 'max:30',
        ]);
        if ($errors !== []) {
            throw new ValidationException($errors, $input);
        }
        Database::run(
            'UPDATE citizen_profiles SET
               nin = ?, date_of_birth = ?, place_of_birth = ?, gender = ?,
               phone = ?, wilaya_id = ?, commune_id = ?
             WHERE user_id = ?',
            [
                ($input['nin'] ?? '') !== '' ? (string) $input['nin'] : null,
                ($input['date_of_birth'] ?? '') !== '' ? (string) $input['date_of_birth'] : null,
                ($input['place_of_birth'] ?? '') !== '' ? (string) $input['place_of_birth'] : null,
                in_array($input['gender'] ?? '', ['male', 'female'], true) ? $input['gender'] : null,
                ($input['phone'] ?? '') !== '' ? (string) $input['phone'] : null,
                ($input['wilaya'] ?? '') !== '' ? (int) $input['wilaya'] : null,
                ($input['commune'] ?? '') !== '' ? (int) $input['commune'] : null,
                $userId,
            ]
        );
        Logger::audit($userId, 'profile.update', 'user', $userId, []);
    }

    public static function profile(int $userId): ?array
    {
        return Database::one('SELECT * FROM citizen_profiles WHERE user_id = ?', [$userId]);
    }

    /** All complaints/reports/receptions belonging to an account (C-10). */
    public static function citizenRecords(int $userId): array
    {
        return [
            'complaints' => Database::all(
                'SELECT id, reference, status, created_at FROM complaints
                 WHERE citizen_user_id = ? ORDER BY created_at DESC',
                [$userId]
            ),
            'reports' => Database::all(
                'SELECT id, reference, verification_status AS status, created_at FROM register_reports
                 WHERE reporter_user_id = ? ORDER BY created_at DESC',
                [$userId]
            ),
            'receptions' => Database::all(
                'SELECT id, reference, status, created_at FROM reception_requests
                 WHERE requester_user_id = ? ORDER BY created_at DESC',
                [$userId]
            ),
        ];
    }
}
