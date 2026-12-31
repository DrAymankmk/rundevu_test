<?php

namespace App\Http\Controllers\AdminPanel\MainAdmin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class RolesController extends Controller
{
    public function index()
    {
        // Platform admin roles only: super_admin + custom global roles (not clinic staff templates).
        $roles = Role::global()
            ->where(function ($q) {
                $q->where('name', 'super_admin')
                    ->orWhere('is_system', 0);
            })
            ->withCount('permissions')
            ->latest()
            ->get();

        return view('main_admin.roles_permissions.roles', compact('roles'));
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'    => [
                'required', 'string', 'max:255',
                Rule::unique('roles', 'name')->where(function ($q) {
                    return $q->where('guard_name', 'web')->whereNull('clinic_id');
                }),
            ],
            'name_ar' => 'nullable|string|max:255',
            'status'  => 'required|in:1,0',
        ]);

        $role = Role::create([
            'name' => $request->name,
            'name_ar' => $request->name_ar,
            'status' => $request->status,
            'guard_name' => 'web',
            'clinic_id' => null,
            'is_system' => 0,
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        session()->flash('success', trans('messages.Added'));
        return redirect()->back();
    }

    public function show(Role $role)
    {
        abort_unless($role->clinic_id === null, 404);

        $role->load('permissions');

        $catalogNames = collect(config('permissions_catalog.groups', []))
            ->flatMap(function ($group) {
                return collect($group['permissions'] ?? [])->pluck('name');
            })
            ->filter()
            ->unique()
            ->diff(PermissionCatalog::platformEditorHiddenNames())
            ->values()
            ->all();

        // Only catalog groups/children — hides legacy permission noise.
        $permissions = Permission::with(['child' => function ($q) use ($catalogNames) {
                $q->where('status', 1)
                    ->whereIn('name', $catalogNames)
                    ->orderBy('id');
            }])
            ->whereNull('parent_id')
            ->where('status', 1)
            ->where('name', 'like', 'group.%')
            ->orderBy('id')
            ->get()
            ->filter(fn ($group) => $group->child->isNotEmpty())
            ->values();

        $assignedIds = $role->permissions->pluck('id')->map(fn ($id) => (int) $id)->all();

        return view('main_admin.roles_permissions.permissions', compact('role', 'permissions', 'assignedIds'));
    }

    public function edit(Role $role)
    {
        abort_unless($role->clinic_id === null, 404);

        return redirect()->route('roles.index');
    }

    public function update(Request $request, Role $role)
    {
        abort_unless($role->clinic_id === null, 404);

        $rules = [
            'name_ar' => 'nullable|string|max:255',
            'status'  => 'required|in:1,0',
        ];

        if ($role->is_system) {
            // System role key (name) is immutable; only label + status.
            $rules['name'] = 'nullable|string|max:255';
        } else {
            $rules['name'] = [
                'required', 'string', 'max:255',
                Rule::unique('roles', 'name')->where(function ($q) {
                    return $q->where('guard_name', 'web')->whereNull('clinic_id');
                })->ignore($role->id),
            ];
        }

        $validated = $request->validate($rules);

        $role->name_ar = $validated['name_ar'] ?? null;
        $role->status = (int) $validated['status'];
        if (! $role->is_system && ! empty($validated['name'])) {
            $role->name = $validated['name'];
        }
        $role->save();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('roles.index')
            ->with('success', trans('messages.updated'));
    }

    public function destroy(Role $role)
    {
        abort_unless($role->clinic_id === null, 404);

        if ($role->is_system) {
            return redirect()->route('roles.index')->withErrors(['role' => 'System roles cannot be deleted.']);
        }

        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->route('roles.index')
            ->with('success', trans('messages.deleted'));
    }

    public function updatePermissions(Request $request, Role $role)
    {
        abort_unless($role->clinic_id === null, 403);

        // Form posts permission IDs as strings; Spatie v6 only treats is_int() as IDs
        // (string "249" is resolved as a permission *name* and throws).
        $ids = collect($request->input('permissions', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $ids = PermissionCatalog::dropActionsWithoutView($ids);

        $permissions = $ids === []
            ? collect()
            : Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('id', $ids)
                ->whereNotNull('parent_id') // action perms only, never group parents
                ->get();

        // Platform roles hold platform permissions only: clinic / reception ones are dropped.
        $permissions = $permissions->whereIn('name', PermissionCatalog::platformPermissionNames())->values();

        $role->syncPermissions($permissions);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()
            ->back()
            ->with('success', __('authz.permissions_updated'));
    }
}
