<?php

namespace App\Http\Controllers\AdminPanel\Clinic;

use App\Http\Controllers\Controller;
use App\Models\AppType as AppTypeModel;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Auth\ClinicContext;
use App\Support\AppType;
use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class RolesController extends Controller
{
    protected function orgId(ClinicContext $ctx): int
    {
        $orgId = $ctx->orgId();
        abort_unless($orgId, 403);
        abort_unless(in_array($ctx->appType(), AppType::clinicAdminTypes(), true), 403);

        return $orgId;
    }

    /**
     * Selectable account types on the role form (canonical clinic_admin + reception).
     *
     * @return list<int>
     */
    protected function selectableRoleAppTypes(): array
    {
        return PermissionCatalog::staffRoleAppTypes();
    }

    /**
     * All app_types that belong on clinic-owned roles (1/7/11 + reception).
     *
     * @return list<int>
     */
    protected function allowedRoleAppTypes(): array
    {
        return PermissionCatalog::clinicRoleAppTypes();
    }

    protected function isAllowedRoleAppType(?int $appType): bool
    {
        return $appType && in_array((int) $appType, $this->allowedRoleAppTypes(), true);
    }

    /**
     * Persist clinic/branch/clinic_admin as canonical clinic_admin (11).
     */
    protected function normalizeRoleAppType(int $appType): int
    {
        return PermissionCatalog::canonicalizeAppType($appType);
    }

    public function index(Request $request, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $staffAppTypes = $this->selectableRoleAppTypes();

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 20, 50], true)) {
            $perPage = 10;
        }

        $query = Role::clinicOwned($orgId)
            ->withCount('permissions')
            ->orderByDesc('is_system')
            ->orderBy('app_type')
            ->orderBy('name');

        if ($request->filled('app_type')) {
            $filterType = (int) $request->app_type;
            if (PermissionCatalog::isClinicAdminAppType($filterType)) {
                $query->whereIn('app_type', AppType::clinicAdminTypes());
            } else {
                $query->where('app_type', $filterType);
            }
        }
        if ($request->filled('status') && in_array($request->status, ['0', '1'], true)) {
            $query->where('status', (int) $request->status);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('name_ar', 'like', "%{$q}%");
            });
        }

        $roles = $query->paginate($perPage)->withQueryString();
        $appTypes = AppTypeModel::whereIn('id', $this->allowedRoleAppTypes())
            ->orderBy('id')
            ->get()
            ->keyBy('id');
        // Form/filter options: canonical clinic_admin (11) + reception (2) only.
        $formAppTypes = $appTypes->only($staffAppTypes);

        $statsBase = Role::clinicOwned($orgId);
        $stats = [
            'total' => (clone $statsBase)->count(),
            'active' => (clone $statsBase)->where('status', 1)->count(),
            'system' => (clone $statsBase)->where('is_system', 1)->count(),
            'custom' => (clone $statsBase)->where('is_system', 0)->count(),
        ];

        return view('clinic.roles.index', compact('roles', 'orgId', 'staffAppTypes', 'appTypes', 'formAppTypes', 'stats'));
    }

    public function store(Request $request, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);

        $request->validate([
            'name' => 'required|string|max:100',
            'name_ar' => 'nullable|string|max:255',
            'app_type' => ['required', Rule::in($this->selectableRoleAppTypes())],
            'status' => 'required|in:1,0',
        ]);

        $slug = 'clinic_' . $orgId . '_' . Str::slug($request->name, '_');
        if ($slug === 'clinic_' . $orgId . '_') {
            $slug = 'clinic_' . $orgId . '_role_' . time();
        }

        $exists = Role::where('name', $slug)->where('guard_name', 'web')->exists();
        if ($exists) {
            $slug .= '_' . Str::random(4);
        }

        Role::create([
            'name' => $slug,
            'name_ar' => $request->name_ar ?: $request->name,
            'status' => $request->status,
            'guard_name' => 'web',
            'clinic_id' => $orgId,
            'app_type' => $this->normalizeRoleAppType((int) $request->app_type),
            'is_system' => 0,
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->back()->with('success', trans('messages.Added'));
    }

    public function show($id, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $role = Role::clinicOwned($orgId)->where('id', $id)->with('permissions')->firstOrFail();
        abort_if($role->name === 'super_admin', 403);

        if (! $this->isAllowedRoleAppType($role->app_type ? (int) $role->app_type : null)) {
            return redirect()
                ->route('clinic.roles.index')
                ->withErrors(['role' => __('authz.role_missing_app_type')]);
        }

        // Normalize legacy clinic/branch stamps so permission UI uses clinic_admin audience.
        $audienceAppType = $this->normalizeRoleAppType((int) $role->app_type);
        if ((int) $role->app_type !== $audienceAppType) {
            $role->forceFill(['app_type' => $audienceAppType])->save();
        }

        $allowedNames = PermissionCatalog::permissionNamesForAppType($audienceAppType);
        $groupNames = PermissionCatalog::groupNamesForAppType($audienceAppType);

        $permissions = Permission::with(['child' => function ($q) use ($allowedNames) {
                $q->where('status', 1)
                    ->whereIn('name', $allowedNames)
                    ->orderBy('id');
            }])
            ->whereNull('parent_id')
            ->where('status', 1)
            ->whereIn('name', $groupNames)
            ->orderBy('id')
            ->get()
            ->filter(function ($group) {
                return $group->child->isNotEmpty();
            })
            ->values();

        // Always compare as ints — Spatie/pivot can surface string IDs and break checkbox state.
        $assignedIds = $role->permissions
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $appTypes = AppTypeModel::whereIn('id', $this->allowedRoleAppTypes())
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        return view('clinic.roles.permissions', compact('role', 'permissions', 'orgId', 'appTypes', 'assignedIds'));
    }

    public function update(Request $request, $id, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $role = Role::clinicOwned($orgId)->where('id', $id)->firstOrFail();

        $request->validate([
            'name_ar' => 'nullable|string|max:255',
            'app_type' => ['required', Rule::in($this->selectableRoleAppTypes())],
            'status' => 'required|in:1,0',
        ]);

        $newAppType = $this->normalizeRoleAppType((int) $request->app_type);
        $appTypeChanged = (int) $role->app_type !== $newAppType;

        $role->update([
            'name_ar' => $request->name_ar ?: $role->name_ar,
            'app_type' => $newAppType,
            'status' => $request->status,
        ]);

        if ($appTypeChanged) {
            $allowedIds = PermissionCatalog::filterPermissionIdsForAppType(
                $newAppType,
                $role->permissions()->pluck('id')->all()
            );
            $role->syncPermissions($allowedIds);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->back()->with('success', trans('messages.updated'));
    }

    public function destroy($id, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $role = Role::clinicOwned($orgId)->where('id', $id)->firstOrFail();
        abort_if($role->is_system, 403);

        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('clinic.roles.index')->with('success', trans('messages.deleted'));
    }

    public function updatePermissions(Request $request, $id, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $role = Role::clinicOwned($orgId)->where('id', $id)->with('permissions')->firstOrFail();

        if (! $this->isAllowedRoleAppType($role->app_type ? (int) $role->app_type : null)) {
            return redirect()
                ->route('clinic.roles.index')
                ->withErrors(['role' => __('authz.role_missing_app_type')]);
        }

        $audienceAppType = $this->normalizeRoleAppType((int) $role->app_type);
        if ((int) $role->app_type !== $audienceAppType) {
            $role->forceFill(['app_type' => $audienceAppType])->save();
        }

        $allowedIds = PermissionCatalog::permissionIdsForAppType($audienceAppType)
            ->map(fn ($id) => (int) $id);

        $incoming = collect($request->input('permissions', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->intersect($allowedIds->all())
            ->values()
            ->all();

        // Unchecking View must drop that module's create/update/delete/etc.
        $incoming = PermissionCatalog::dropActionsWithoutView($incoming);

        // Preserve only permissions outside this role's editable audience.
        $preserved = $role->permissions
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->diff($allowedIds->all());

        $permissionIds = collect($incoming)->merge($preserved)->unique()->values()->all();
        $permissions = $permissionIds === []
            ? collect()
            : Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('id', $permissionIds)
                ->get();

        $role->syncPermissions($permissions);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Ensure next request for assigned users reloads grants (no stale Spatie cache).
        app()->forgetInstance(PermissionRegistrar::class);

        return redirect()->back()->with('success', __('authz.permissions_updated'));
    }
}
