<?php

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Models\Permission;
use App\Models\Role;
use App\Support\AppType;
use App\Support\PermissionCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Reset authz tables and seed:
 *   - super_admin (global, clinic_id null) → platform admins
 *   - clinic_admin + receptionist per org clinic (clinic_id set) → clinic roles page
 */
class AuthzBootstrapCommand extends Command
{
    protected $signature = 'authz:bootstrap
                            {--no-fresh : Do not truncate; upsert permissions/roles instead}
                            {--no-assign : Seed only; do not assign roles to accounts}';

    protected $description = 'Clear/seed permissions + super_admin and per-clinic clinic_admin/receptionist roles, then assign by app_type';

    /** Global roles (clinic_id null). */
    protected array $globalRoles = [
        'super_admin',
    ];

    /** System roles cloned onto each org clinic (clinic_id = org id). */
    protected array $clinicScopedRoles = [
        'clinic_admin',
        'receptionist',
    ];

    public function handle()
    {
        $fresh = ! $this->option('no-fresh');
        $assign = ! $this->option('no-assign');

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        if ($fresh) {
            $this->warn('Clearing roles, permissions, and assignment pivots...');
            $this->wipeAuthzTables();
        }

        $this->info('Seeding permissions from permissions_catalog...');
        $allPermissionNames = $this->seedPermissions();

        $this->info('Seeding global role: '.implode(', ', $this->globalRoles).'...');
        $this->seedGlobalRoles($allPermissionNames);

        $orgIds = $this->orgClinicIds();
        $this->info('Seeding clinic-scoped roles ('.implode(', ', $this->clinicScopedRoles).') for '.count($orgIds).' clinic(s)...');
        $this->seedClinicScopedRoles($orgIds, $allPermissionNames);

        $this->normalizeClinicAdminRoleAppTypes();

        if ($assign) {
            $this->info('Assigning roles to accounts by app_type...');
            $stats = $this->assignRolesToAccounts();
            $this->line("  super_admin  → {$stats['super_admin']} platform admin account(s)");
            $this->line("  clinic_admin → {$stats['clinic_admin']} clinic admin account(s)");
            $this->line("  receptionist → {$stats['receptionist']} reception account(s)");
        } else {
            $this->comment('Skipped account assignment (--no-assign).');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->info('Done. Permission cache cleared.');

        return 0;
    }

    protected function wipeAuthzTables(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            config('permission.table_names.role_has_permissions', 'role_has_permissions'),
            config('permission.table_names.model_has_roles', 'model_has_roles'),
            config('permission.table_names.model_has_permissions', 'model_has_permissions'),
            config('permission.table_names.permissions', 'permissions'),
            config('permission.table_names.roles', 'roles'),
        ] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        // Legacy dual-write column on clinics
        if (Schema::hasColumn('clinics', 'role_id')) {
            DB::table('clinics')->update(['role_id' => null]);
        }

        Schema::enableForeignKeyConstraints();
    }

    /**
     * @return list<string>
     */
    protected function seedPermissions(): array
    {
        $catalog = config('permissions_catalog');
        $guard = $catalog['guard'] ?? 'web';
        $allPermissionNames = [];

        foreach ($catalog['groups'] as $group) {
            $groupName = 'group.'.$group['key'];

            $parent = Permission::query()->firstOrNew([
                'name' => $groupName,
                'guard_name' => $guard,
            ]);
            $parent->fill([
                'permission' => $group['key'],
                'name_en' => $group['name_en'],
                'name_ar' => $group['name_ar'],
                'type' => $group['type'] ?? 'admin',
                'flag' => 0,
                'status' => 1,
                'parent_id' => null,
            ]);
            $parent->save();

            foreach ($group['permissions'] as $item) {
                $permission = Permission::query()->firstOrNew([
                    'name' => $item['name'],
                    'guard_name' => $guard,
                ]);
                $permission->fill([
                    'permission' => $item['name'],
                    'name_en' => $item['name_en'],
                    'name_ar' => $item['name_ar'],
                    'type' => $group['type'] ?? 'admin',
                    'flag' => 1,
                    'status' => 1,
                    'parent_id' => $parent->id,
                ]);
                $permission->save();

                $allPermissionNames[] = $item['name'];
            }
        }

        return array_values(array_unique($allPermissionNames));
    }

    /**
     * Org clinics that own roles shown on /admin/clinic/roles.
     *
     * @return list<int>
     */
    protected function orgClinicIds(): array
    {
        $fromRoots = Clinic::query()
            ->whereIn('app_type', [AppType::CLINIC, AppType::BRANCH])
            ->pluck('id');

        $fromParents = Clinic::query()
            ->whereNotNull('parent_id')
            ->distinct()
            ->pluck('parent_id');

        return $fromRoots
            ->merge($fromParents)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $allPermissionNames
     */
    protected function seedGlobalRoles(array $allPermissionNames): void
    {
        foreach ($this->globalRoles as $roleName) {
            $this->upsertRole($roleName, null, $allPermissionNames);
        }
    }

    /**
     * @param  list<int>  $orgIds
     * @param  list<string>  $allPermissionNames
     */
    protected function seedClinicScopedRoles(array $orgIds, array $allPermissionNames): void
    {
        if ($orgIds === []) {
            $this->comment('  No org clinics found; skipped clinic-scoped roles.');

            return;
        }

        $created = 0;
        foreach ($orgIds as $orgId) {
            foreach ($this->clinicScopedRoles as $baseRole) {
                $scopedName = PermissionCatalog::clinicScopedRoleName($orgId, $baseRole);
                $this->upsertRole($baseRole, $orgId, $allPermissionNames, $scopedName);
                $created++;
            }
        }

        $this->line("  created/updated {$created} clinic-scoped role row(s)");
    }

    /**
     * @param  list<string>  $allPermissionNames
     */
    protected function upsertRole(
        string $catalogRoleName,
        ?int $clinicId,
        array $allPermissionNames,
        ?string $roleName = null
    ): void {
        $catalog = config('permissions_catalog');
        $guard = $catalog['guard'] ?? 'web';
        $roleDefs = $catalog['roles'] ?? [];
        $roleAppTypes = $catalog['role_app_types'] ?? [];

        $roleDef = $roleDefs[$catalogRoleName] ?? null;
        if (! $roleDef) {
            $this->error("Role [{$catalogRoleName}] missing from permissions_catalog.roles");

            return;
        }

        $name = $roleName ?: $catalogRoleName;

        $role = Role::query()->firstOrNew([
            'name' => $name,
            'guard_name' => $guard,
        ]);
        $appType = $roleAppTypes[$catalogRoleName] ?? null;
        if ($appType !== null) {
            $appType = PermissionCatalog::canonicalizeAppType((int) $appType);
        }

        $role->fill([
            'name_ar' => $roleDef['name_ar'] ?? $catalogRoleName,
            'status' => 1,
            'clinic_id' => $clinicId,
            'is_system' => 1,
            'app_type' => $appType,
        ]);
        $role->save();

        $perms = $roleDef['permissions'] ?? [];
        if (in_array('*', $perms, true)) {
            $role->syncPermissions($allPermissionNames);
            $this->line("  {$name}: all ".count($allPermissionNames).' permissions');
        } elseif (in_array('@audience', $perms, true)) {
            // All catalog permissions for this role's app_type audience
            // (clinic_admin family, receptionist, etc.).
            $audienceType = $appType ?? AppType::CLINIC_ADMIN;
            $audienceNames = PermissionCatalog::permissionNamesForAppType((int) $audienceType);
            $existing = array_values(array_filter($audienceNames, function ($permName) use ($guard) {
                return Permission::query()->where('name', $permName)->where('guard_name', $guard)->exists();
            }));
            $role->syncPermissions($existing);
            $this->line("  {$name}: audience ".count($existing).' permissions (app_type '.$audienceType.')');
        } else {
            $existing = array_values(array_filter($perms, function ($permName) use ($guard) {
                return Permission::query()->where('name', $permName)->where('guard_name', $guard)->exists();
            }));
            $role->syncPermissions($existing);
            if ($clinicId === null) {
                $this->line("  {$name}: ".count($existing).' permissions');
            }
        }
    }

    /**
     * Clinic / branch / clinic_admin (1, 7, 11) share clinic_admin roles — stamp as 11.
     */
    protected function normalizeClinicAdminRoleAppTypes(): void
    {
        $updated = Role::query()
            ->whereNotNull('clinic_id')
            ->whereIn('app_type', [AppType::CLINIC, AppType::BRANCH])
            ->update(['app_type' => AppType::CLINIC_ADMIN]);

        if ($updated > 0) {
            $this->line("  normalized {$updated} clinic-owned role(s) app_type 1/7 → 11");
        }
    }

    /**
     * @return array{super_admin:int,clinic_admin:int,receptionist:int}
     */
    protected function assignRolesToAccounts(): array
    {
        $stats = [
            'super_admin' => 0,
            'clinic_admin' => 0,
            'receptionist' => 0,
        ];

        $map = [
            AppType::PLATFORM_ADMIN => 'super_admin',
            AppType::CLINIC => 'clinic_admin',
            AppType::BRANCH => 'clinic_admin',
            AppType::CLINIC_ADMIN => 'clinic_admin',
            AppType::RECEPTION => 'receptionist',
        ];

        Clinic::query()
            ->whereIn('app_type', array_keys($map))
            ->orderBy('id')
            ->chunkById(200, function ($clinics) use ($map, &$stats) {
                foreach ($clinics as $clinic) {
                    $baseRole = $map[(int) $clinic->app_type] ?? null;
                    if (! $baseRole) {
                        continue;
                    }

                    if ($baseRole === 'super_admin') {
                        $clinic->syncPrimaryRole('super_admin');
                        $stats['super_admin']++;
                        continue;
                    }

                    $orgId = $clinic->parent_id ? (int) $clinic->parent_id : (int) $clinic->id;
                    $roleName = PermissionCatalog::clinicScopedRoleName($orgId, $baseRole);

                    if (! Role::query()->where('name', $roleName)->where('guard_name', 'web')->exists()) {
                        // Org missing from seed set — create on the fly from catalog.
                        $this->upsertRole($baseRole, $orgId, [], $roleName);
                    }

                    $clinic->syncPrimaryRole($roleName);
                    $stats[$baseRole]++;
                }
            });

        return $stats;
    }
}
