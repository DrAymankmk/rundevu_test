<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Collection;

/**
 * Resolves permissions_catalog scopes for role options + permission UIs by app_type.
 */
final class PermissionCatalog
{
    public static function guard(): string
    {
        return (string) config('permissions_catalog.guard', 'web');
    }

    /**
     * Account types clinic admins may create as org staff / custom roles.
     * Org roots (clinic=1, branch=7) are excluded — they use clinic_admin roles.
     *
     * @return list<int>
     */
    public static function staffRoleAppTypes(): array
    {
        return array_values(array_map(
            'intval',
            config('permissions_catalog.clinic_staff_app_types', [
                AppType::CLINIC_ADMIN,
                AppType::RECEPTION,
            ])
        ));
    }

    /**
     * App types allowed on clinic-owned roles (clinic_admin family + reception).
     *
     * @return list<int>
     */
    public static function clinicRoleAppTypes(): array
    {
        return array_values(array_unique(array_merge(
            AppType::clinicAdminTypes(),
            [AppType::RECEPTION]
        )));
    }

    /**
     * Canonical app_type for permission catalogs / role stamping.
     * Clinic (1), branch (7), clinic_admin (11) → clinic_admin (11).
     */
    public static function canonicalizeAppType(int $appType): int
    {
        return AppType::canonicalizeClinicAdminType($appType);
    }

    public static function isClinicAdminAppType(int $appType): bool
    {
        return AppType::isClinicAdminType($appType);
    }

    public static function defaultRoleFor(int $appType): ?string
    {
        $map = config('permissions_catalog.app_type_default_role', []);
        $appType = self::canonicalizeAppType($appType);

        return $map[$appType] ?? null;
    }

    /**
     * Unique Spatie role name for a clinic-owned copy of a catalog role
     * (e.g. clinic_12_clinic_admin). Required because roles.name+guard is unique.
     */
    public static function clinicScopedRoleName(int $clinicId, string $baseRole): string
    {
        return 'clinic_'.$clinicId.'_'.$baseRole;
    }

    /**
     * Prefer clinic-owned default role; fall back to global system role name.
     */
    public static function resolveDefaultRoleName(int $clinicId, int $appType): string
    {
        $base = self::defaultRoleFor($appType);
        abort_unless($base, 422, 'No default role configured for this account type.');

        $scoped = self::clinicScopedRoleName($clinicId, $base);
        $guard = self::guard();

        if (Role::query()->where('name', $scoped)->where('guard_name', $guard)->exists()) {
            return $scoped;
        }

        if (Role::query()->where('name', $base)->where('guard_name', $guard)->exists()) {
            return $base;
        }

        abort(422, 'Default role is missing; run authz:bootstrap.');
    }

    public static function roleAppType(string $roleName): ?int
    {
        $map = config('permissions_catalog.role_app_types', []);
        if (! array_key_exists($roleName, $map)) {
            return null;
        }

        return (int) $map[$roleName];
    }

    /**
     * Role.app_type values accepted when assigning roles to staff of $appType.
     *
     * @return list<int>
     */
    public static function compatibleRoleAppTypes(int $appType): array
    {
        $aliases = config('permissions_catalog.role_app_type_aliases', []);
        if (isset($aliases[$appType]) && is_array($aliases[$appType])) {
            return array_values(array_unique(array_map('intval', $aliases[$appType])));
        }

        return [$appType];
    }

    /**
     * Create/update the permission rows (group.* parents and their children) from the catalog.
     * Safe to run repeatedly; used by authz:bootstrap and by migrations that add permissions.
     *
     * @return list<string> every catalog permission name
     */
    public static function syncPermissionRows(): array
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
     * What a permission controls, for the role editor info tooltip (config/permissions_help.php).
     *
     * @return array<string, string> section key (sidebar|page|actions|note) => text in the current locale
     */
    public static function help(string $name): array
    {
        // Keys contain dots (e.g. "offers.view"), so read the whole array instead of config('a.b.c').
        $entry = config('permissions_help', [])[$name] ?? null;
        if (! is_array($entry)) {
            return [];
        }

        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $out = [];
        foreach (['sidebar', 'page', 'actions', 'note'] as $section) {
            $text = $entry[$section][$locale] ?? $entry[$section]['en'] ?? null;
            if (is_string($text) && $text !== '') {
                $out[$section] = $text;
            }
        }

        return $out;
    }

    /**
     * Permissions platform roles (super_admin and custom platform roles) can hold: ones with no
     * audience (platform-only) or whose audience includes platform admins. The permission's own
     * "for" wins over its group's.
     *
     * @return list<string>
     */
    public static function platformPermissionNames(): array
    {
        $names = [];
        foreach (self::groups() as $group) {
            $groupFor = self::normalizeFor($group['for'] ?? null);
            foreach ($group['permissions'] ?? [] as $item) {
                $for = self::normalizeFor($item['for'] ?? null) ?? $groupFor;
                if ($for === null || $for === [] || in_array(AppType::PLATFORM_ADMIN, $for, true)) {
                    $names[] = $item['name'];
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Clinic / reception / other-dashboard permissions: not shown in the platform role editor,
     * and removed from platform roles when they are saved.
     *
     * @return list<string>
     */
    public static function platformEditorHiddenNames(): array
    {
        return self::groups()
            ->flatMap(fn ($group) => collect($group['permissions'] ?? [])->pluck('name'))
            ->unique()
            ->diff(self::platformPermissionNames())
            ->values()
            ->all();
    }

    public static function groups(): Collection
    {
        return collect(config('permissions_catalog.groups', []));
    }

    /**
     * Permission names assignable when editing a role for the given staff app_type.
     * Clinic admin family (1, 7, 11) shares the same audience.
     *
     * @return list<string>
     */
    public static function permissionNamesForAppType(int $appType): array
    {
        $matchTypes = self::compatibleRoleAppTypes($appType);
        $names = [];

        foreach (self::groups() as $group) {
            $groupFor = self::normalizeFor($group['for'] ?? null);

            foreach ($group['permissions'] ?? [] as $item) {
                $for = self::normalizeFor($item['for'] ?? null);
                if ($for === null) {
                    $for = $groupFor;
                }

                // No audience => platform-only; skip for clinic role editors.
                if ($for === null || $for === []) {
                    continue;
                }

                if (array_intersect($matchTypes, $for) !== []) {
                    $names[] = $item['name'];
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Parent group Spatie names (group.*) that have at least one permission for the app_type.
     *
     * @return list<string>
     */
    public static function groupNamesForAppType(int $appType): array
    {
        $allowed = array_flip(self::permissionNamesForAppType($appType));
        $groups = [];

        foreach (self::groups() as $group) {
            foreach ($group['permissions'] ?? [] as $item) {
                if (isset($allowed[$item['name']])) {
                    $groups[] = 'group.' . $group['key'];
                    break;
                }
            }
        }

        return array_values(array_unique($groups));
    }

    /**
     * All permission names that are scoped to any clinic staff app_type.
     *
     * @return list<string>
     */
    public static function allStaffScopedPermissionNames(): array
    {
        $names = [];
        // Include full clinic_admin family + selectable staff types so sync preserve/filter is complete.
        foreach (array_unique(array_merge(self::clinicRoleAppTypes(), self::staffRoleAppTypes())) as $appType) {
            $names = array_merge($names, self::permissionNamesForAppType((int) $appType));
        }

        return array_values(array_unique($names));
    }

    public static function permissionIdsForAppType(int $appType): Collection
    {
        $names = self::permissionNamesForAppType($appType);
        if ($names === []) {
            return collect();
        }

        return Permission::query()
            ->whereIn('name', $names)
            ->pluck('id');
    }

    public static function staffScopedPermissionIds(): Collection
    {
        $names = self::allStaffScopedPermissionNames();
        if ($names === []) {
            return collect();
        }

        return Permission::query()
            ->whereIn('name', $names)
            ->pluck('id');
    }

    /**
     * @param  array<int|string>  $permissionIds
     * @return list<int>
     */
    public static function filterPermissionIdsForAppType(int $appType, array $permissionIds): array
    {
        $allowed = self::permissionIdsForAppType($appType)->map(fn ($id) => (int) $id)->all();
        $allowedFlip = array_flip($allowed);

        $out = [];
        foreach ($permissionIds as $id) {
            $id = (int) $id;
            if ($id && isset($allowedFlip[$id])) {
                $out[] = $id;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Drop module action permissions when that module's *.view is not granted.
     * Unchecking View clears Create/Update/Delete even if those boxes were left checked.
     *
     * @param  array<int|string>  $permissionIds
     * @return list<int>
     */
    public static function dropActionsWithoutView(array $permissionIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $permissionIds))));
        if ($ids === []) {
            return [];
        }

        $namesById = Permission::query()
            ->whereIn('id', $ids)
            ->pluck('name', 'id')
            ->all();

        $granted = [];
        foreach ($namesById as $name) {
            $granted[(string) $name] = true;
        }

        $neededViews = [];
        foreach ($namesById as $name) {
            $name = (string) $name;
            if (str_ends_with($name, '.view') || ! str_contains($name, '.')) {
                continue;
            }
            $prefix = preg_replace('/\.[^.]+$/', '', $name);
            if (is_string($prefix) && $prefix !== '') {
                $neededViews[$prefix.'.view'] = true;
            }
        }

        if ($neededViews === []) {
            return $ids;
        }

        $existingViews = array_flip(
            Permission::query()
                ->whereIn('name', array_keys($neededViews))
                ->pluck('name')
                ->all()
        );

        $kept = [];
        foreach ($namesById as $id => $name) {
            $name = (string) $name;
            if (str_ends_with($name, '.view') || ! str_contains($name, '.')) {
                $kept[] = (int) $id;
                continue;
            }

            $prefix = preg_replace('/\.[^.]+$/', '', $name);
            $viewName = is_string($prefix) ? $prefix.'.view' : '';
            if ($viewName === '' || ! isset($existingViews[$viewName]) || isset($granted[$viewName])) {
                $kept[] = (int) $id;
            }
        }

        return array_values(array_unique($kept));
    }

    /**
     * @return Collection<int, Role>
     */
    public static function assignableRoles(int $clinicId, int $appType): Collection
    {
        return Role::query()
            ->assignableToStaff($clinicId, $appType)
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
    }

    public static function assertRoleAssignable(int $clinicId, int $appType, string $roleName): Role
    {
        $role = Role::query()
            ->assignableToStaff($clinicId, $appType)
            ->where('name', $roleName)
            ->first();

        abort_unless($role, 422, 'Role is not assignable for this account type.');

        return $role;
    }

    public static function resolveRoleNameForStaff(int $clinicId, int $appType, ?string $requestedRole): string
    {
        if ($requestedRole) {
            self::assertRoleAssignable($clinicId, $appType, $requestedRole);

            return $requestedRole;
        }

        return self::resolveDefaultRoleName($clinicId, $appType);
    }

    /**
     * @param  mixed  $for
     * @return list<int>|null
     */
    protected static function normalizeFor($for): ?array
    {
        if ($for === null) {
            return null;
        }

        if (! is_array($for)) {
            return [(int) $for];
        }

        return array_values(array_unique(array_map('intval', $for)));
    }
}
