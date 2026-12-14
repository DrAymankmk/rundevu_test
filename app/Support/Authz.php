<?php

namespace App\Support;

use App\Models\Clinic;

/**
 * Authz helpers shared by Gate, middleware, and admin UI.
 */
final class Authz
{
    /**
     * @return list<string>
     */
    public static function superAdminEmails(): array
    {
        return array_values(array_unique(array_map(
            'strval',
            config('authz.super_admin_emails', [])
        )));
    }

    public static function isSuperAdminEmail(?string $email): bool
    {
        $email = strtolower(trim((string) $email));
        if ($email === '') {
            return false;
        }

        return in_array($email, self::superAdminEmails(), true);
    }

    public static function isEnvSuperAdmin(?Clinic $user): bool
    {
        return $user instanceof Clinic && self::isSuperAdminEmail($user->email ?? null);
    }
}
