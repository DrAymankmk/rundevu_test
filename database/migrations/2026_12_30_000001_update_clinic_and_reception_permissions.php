<?php

use App\Models\Clinic;
use App\Support\AppType;
use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * All permission data changes for the clinic admin and reception dashboards, in one place.
 * (It replaces 2026_12_23_000001_rename_offers_permissions_to_clinic_offers.)
 *
 * 1. Permission rows and labels are synced from config/permissions_catalog.php:
 *    - "Offers" is labelled "Clinic Offers" / "عروض العياده".
 *    - New clinic deals permissions, one per sidebar link: clinic_deals.view,
 *      clinic_deals_financial.view, manage_deals.view, manage_deals.assign, manage_deals.confirm.
 *      deals.* becomes platform-only.
 *    - New clinic report permissions, one per report: report_appointments.view, report_doctors.view,
 *      report_patients.view, report_reviews.view. reports.view becomes platform-only.
 *    - financial_reports.view moves to its own "Financial Reports" group (clinic admins can have it).
 *    - Notifications: clinic/reception roles are offered view + delete only.
 * 2. Existing access is kept: roles that had the old permission get the new ones.
 * 3. Reception roles (receptionist templates, roles stamped app_type 2, and every role held by a
 *    reception account) get the clinic deals permissions, offer_requests.view (Offer requests page)
 *    the Clinic Offers permissions (offers.view/create/update/delete) and the Complaints box
 *    permissions (complaints.view/update/delete). Clinic Offers was opened to reception in the
 *    catalog earlier, but existing reception roles were never given it.
 * 4. The clinic admin dashboard is now checked with dashboards.access.clinic, so every role held by
 *    a clinic admin account (app_type 1, 7, 11), and every clinic admin role, gets it, together with
 *    the clinic deals permissions (Clinic deals, Deals financial, Manage deals).
 * 5. Platform pages now check add / edit / delete separately (before, View or Manage allowed them all).
 *    Platform roles (super_admin and custom global roles) keep what they could do: a role that had the
 *    permission that used to allow an action gets the new action permission.
 * 6. super_admin gets every platform permission.
 * 7. Permissions clinic/reception roles no longer use are removed from them.
 * 8. Platform roles lose clinic / reception permissions (they only hold platform ones now). The shared
 *    view permissions behind platform pages stay: appointments.view, complaints.view, patient_messages.view.
 *
 * Safe to run more than once: rows are upserted and grants skip existing ones.
 */
return new class extends Migration
{
    private const DEALS_VIEW_TO = ['clinic_deals.view', 'clinic_deals_financial.view', 'manage_deals.view'];

    private const CLINIC_DEALS_ALL = [
        'clinic_deals.view', 'clinic_deals_financial.view',
        'manage_deals.view', 'manage_deals.assign', 'manage_deals.confirm',
    ];

    private const REPORTS_TO = ['report_appointments.view', 'report_doctors.view', 'report_patients.view', 'report_reviews.view'];

    /** Removed from clinic/reception roles (now platform-only, or no longer offered to them). */
    private const REMOVE_FROM_CLINIC_ROLES = [
        'deals.view', 'deals.create', 'deals.update', 'deals.delete', 'deals.manage',
        'reports.view',
        'notifications.create', 'notifications.update',
    ];

    /**
     * Platform pages that now check add/edit/delete: [permissions that allowed it before] => [new action permissions].
     */
    private const PLATFORM_ACTION_CARRY_OVER = [
        [['roles.manage'], ['roles.create', 'roles.update', 'roles.delete']],
        [['deals.view'], ['deals.create', 'deals.update', 'deals.delete']],
        [['loyalty_organizations.view'], ['loyalty_organizations.create', 'loyalty_organizations.update', 'loyalty_organizations.delete']],
        [['loyalty_point_rules.view'], ['loyalty_point_rules.create', 'loyalty_point_rules.update', 'loyalty_point_rules.delete']],
        [['loyalty_coupons.view'], ['loyalty_coupons.create', 'loyalty_coupons.update', 'loyalty_coupons.delete']],
        [['points_exchanges.view'], ['points_exchanges.create', 'points_exchanges.update', 'points_exchanges.delete']],
        [['emergency_hospitals.view'], ['emergency_hospitals.create', 'emergency_hospitals.update', 'emergency_hospitals.delete']],
        [['packages.view'], ['packages.create', 'packages.update', 'packages.delete']],
        [['notifications.view'], ['notifications.create', 'notifications.update', 'notifications.delete']],
        [['notification_recipients.view'], ['notification_recipients.create', 'notification_recipients.update', 'notification_recipients.delete']],
        [['contact_us.view'], ['contact_us.update']],
        [['website_media.view'], ['website_media.update']],
        [['website_links.view'], ['website_links.create', 'website_links.update', 'website_links.delete']],
        [['sitemap_links.view'], ['sitemap_links.create', 'sitemap_links.update', 'sitemap_links.delete']],
        [['cms.view', 'cms.pages.view'], ['cms.create', 'cms.update', 'cms.delete']],
        [['blogs.view'], ['blogs.create', 'blogs.update', 'blogs.delete']],
        [['blog_categories.view'], ['blog_categories.create', 'blog_categories.update', 'blog_categories.delete']],
    ];

    public function up()
    {
        // 1) Create/refresh permission rows and labels from the catalog.
        PermissionCatalog::syncPermissionRows();

        $tables = config('permission.table_names');
        $rolesTable = $tables['roles'] ?? 'roles';
        $permissionsTable = $tables['permissions'] ?? 'permissions';
        $pivot = $tables['role_has_permissions'] ?? 'role_has_permissions';
        $modelRoles = $tables['model_has_roles'] ?? 'model_has_roles';
        // These keys are null in config/permission.php, so fall back explicitly.
        $permKey = config('permission.column_names.permission_pivot_key') ?: 'permission_id';
        $roleKey = config('permission.column_names.role_pivot_key') ?: 'role_id';
        $modelKey = config('permission.column_names.model_morph_key') ?: 'model_id';

        $ids = DB::table($permissionsTable)->where('guard_name', 'web')->pluck('id', 'name');
        $idsOf = fn (array $names) => collect($names)->map(fn ($n) => $ids[$n] ?? null)->filter()->values()->all();

        // Clinic / reception roles: scoped to a clinic, or stamped with a non-platform app_type.
        $clinicRoleIds = DB::table($rolesTable)
            ->where('guard_name', 'web')
            ->where('name', '!=', 'super_admin')
            ->where(function ($q) {
                $q->whereNotNull('clinic_id')
                    ->orWhere(function ($q) {
                        $q->whereNotNull('app_type')->where('app_type', '!=', AppType::PLATFORM_ADMIN);
                    });
            })
            ->pluck('id');

        $grants = [];
        $grant = function ($roleIds, array $names) use (&$grants, $idsOf) {
            foreach ($roleIds as $roleId) {
                foreach ($idsOf($names) as $permissionId) {
                    $grants[$roleId.':'.$permissionId] = [(int) $roleId, (int) $permissionId];
                }
            }
        };
        $clinicRolesWith = function (string $name) use ($pivot, $permKey, $roleKey, $ids, $clinicRoleIds) {
            if (! isset($ids[$name])) {
                return collect();
            }

            return DB::table($pivot)
                ->where($permKey, $ids[$name])
                ->whereIn($roleKey, $clinicRoleIds)
                ->pluck($roleKey);
        };

        // 2) Carry existing access over to the new permissions.
        $grant($clinicRolesWith('deals.view'), self::DEALS_VIEW_TO);
        $grant($clinicRolesWith('deals.create'), ['manage_deals.assign']);
        $grant($clinicRolesWith('deals.update'), ['manage_deals.confirm']);
        $grant($clinicRolesWith('reports.view'), self::REPORTS_TO);

        // 3) Reception roles get the clinic deals pages, the Offer requests page and Clinic Offers.
        $receptionAccountIds = DB::table((new Clinic)->getTable())
            ->where('app_type', AppType::RECEPTION)
            ->pluck('id');
        $rolesOfReception = $receptionAccountIds->isEmpty()
            ? collect()
            : DB::table($modelRoles)
                ->where('model_type', Clinic::class)
                ->whereIn($modelKey, $receptionAccountIds)
                ->pluck($roleKey);
        $receptionistRoleIds = DB::table($rolesTable)
            ->where('guard_name', 'web')
            ->where(function ($q) {
                $q->where('name', 'receptionist')
                    ->orWhere('name', 'like', 'clinic\_%\_receptionist')
                    ->orWhere('app_type', AppType::RECEPTION);
            })
            ->pluck('id');
        $grant($rolesOfReception->merge($receptionistRoleIds)->unique(), array_merge(
            self::CLINIC_DEALS_ALL,
            ['offer_requests.view'],
            ['offers.view', 'offers.create', 'offers.update', 'offers.delete'],
            ['complaints.view', 'complaints.update', 'complaints.delete']
        ));

        // 4) Clinic admin dashboard: keep it for every clinic admin account and clinic admin role.
        $clinicAdminTypes = AppType::clinicAdminTypes();
        $clinicAdminAccountIds = DB::table((new Clinic)->getTable())
            ->whereIn('app_type', $clinicAdminTypes)
            ->pluck('id');
        $rolesOfClinicAdmins = $clinicAdminAccountIds->isEmpty()
            ? collect()
            : DB::table($modelRoles)
                ->where('model_type', Clinic::class)
                ->whereIn($modelKey, $clinicAdminAccountIds)
                ->pluck($roleKey);
        $clinicAdminRoles = DB::table($rolesTable)
            ->where('guard_name', 'web')
            ->where(function ($q) use ($clinicAdminTypes) {
                $q->whereIn('app_type', $clinicAdminTypes)
                    ->orWhere('name', 'clinic_admin')
                    ->orWhere('name', 'like', 'clinic\_%\_clinic\_admin');
            })
            ->pluck('id');
        $grant($rolesOfClinicAdmins->merge($clinicAdminRoles)->unique(), array_merge(['dashboards.access.clinic'], self::CLINIC_DEALS_ALL));

        // 5) Platform roles keep the add/edit/delete actions they had before the split.
        $platformRoleIds = DB::table($rolesTable)
            ->where('guard_name', 'web')
            ->whereNull('clinic_id')
            ->where(function ($q) {
                $q->whereNull('app_type')->orWhere('app_type', AppType::PLATFORM_ADMIN);
            })
            ->where(function ($q) {
                $q->where('name', 'super_admin')->orWhere('is_system', 0);
            })
            ->pluck('id');
        foreach (self::PLATFORM_ACTION_CARRY_OVER as [$before, $after]) {
            $beforeIds = $idsOf($before);
            if ($beforeIds === [] || $platformRoleIds->isEmpty()) {
                continue;
            }
            $holders = DB::table($pivot)
                ->whereIn($permKey, $beforeIds)
                ->whereIn($roleKey, $platformRoleIds)
                ->pluck($roleKey)
                ->unique();
            $grant($holders, $after);
        }

        // 6) super_admin holds every platform permission.
        $superAdminIds = DB::table($rolesTable)->where('guard_name', 'web')->where('name', 'super_admin')->pluck('id');
        $grant($superAdminIds, PermissionCatalog::platformPermissionNames());

        $rows = array_map(fn ($pair) => [$roleKey => $pair[0], $permKey => $pair[1]], array_values($grants));
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($pivot)->insertOrIgnore($chunk);
        }

        // 7) Drop the permissions clinic/reception roles no longer use.
        $removeIds = $idsOf(self::REMOVE_FROM_CLINIC_ROLES);
        if ($removeIds !== [] && $clinicRoleIds->isNotEmpty()) {
            DB::table($pivot)
                ->whereIn($roleKey, $clinicRoleIds)
                ->whereIn($permKey, $removeIds)
                ->delete();
        }

        // 8) Platform roles hold platform permissions only.
        $clinicSideIds = $idsOf(PermissionCatalog::platformEditorHiddenNames());
        if ($clinicSideIds !== [] && $platformRoleIds->isNotEmpty()) {
            DB::table($pivot)
                ->whereIn($roleKey, $platformRoleIds)
                ->whereIn($permKey, $clinicSideIds)
                ->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down()
    {
        // No-op: the old grants can't be rebuilt exactly (roles may have been edited since),
        // and the new permission rows are harmless if left in place.
    }
};
