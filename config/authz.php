<?php

use App\Support\AppType;

return [

    /*
    |--------------------------------------------------------------------------
    | Authz v2 enforcement
    |--------------------------------------------------------------------------
    |
    | When AUTHZ_ENFORCE_PERMISSIONS=false, permission middleware is soft
    | (does not 403) so you can seed roles first. Dashboard app_type checks
    | are enabled by default.
    |
    */

    'enabled' => (bool) env('AUTHZ_V2', true),

    'enforce_dashboard' => (bool) env('AUTHZ_ENFORCE_DASHBOARD', true),

    'enforce_permissions' => (bool) env('AUTHZ_ENFORCE_PERMISSIONS', false),

    'enforce_active_account' => (bool) env('AUTHZ_ENFORCE_ACTIVE', true),

    /*
    | Comma-separated clinic emails that bypass Spatie roles/permissions.
    | These accounts always pass Gate/permission checks (full UI access).
    */
    'super_admin_emails' => array_values(array_filter(array_map(
        static fn ($email) => strtolower(trim((string) $email)),
        explode(',', (string) env('AUTHZ_SUPER_ADMIN_EMAILS', ''))
    ))),

    /*
    | Password for the /authz-recovery page, which restores the Roles &
    | Permissions grants to a clinic role. Leave empty to disable the page (404).
    */
    'recovery_password' => (string) env('AUTHZ_RECOVERY_PASSWORD', ''),

    'dashboard_aliases' => [
        'platform' => [AppType::PLATFORM_ADMIN],
        'reception' => [AppType::RECEPTION],
        'doctor' => [AppType::DOCTOR],
        'clinic' => AppType::clinicAdminTypes(),
        'pharmacy' => [AppType::PHARMACY],
        'lab' => AppType::labTypes(),
        'nursing' => [AppType::NURSING],
        'accounting' => [AppType::ACCOUNTING],
        'insurance' => [AppType::INSURANCE],
    ],

];
