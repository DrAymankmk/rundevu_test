<?php

namespace App\Http\Controllers\AdminPanel\Clinic;

use App\Http\Controllers\Controller;
use App\Models\AppType;
use App\Models\Clinic;
use App\Services\Auth\ClinicContext;
use App\Support\AppType as AppTypeId;
use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    protected function orgId(ClinicContext $ctx): int
    {
        $orgId = $ctx->orgId();
        abort_unless($orgId, 403);
        abort_unless(in_array($ctx->appType(), AppTypeId::clinicAdminTypes(), true), 403);

        return $orgId;
    }

    protected function allowedStaffTypes(): array
    {
        return PermissionCatalog::staffRoleAppTypes();
    }

    protected function rolesByAppType(int $orgId, array $appTypes): array
    {
        $map = [];
        foreach ($appTypes as $type) {
            $type = (int) $type;
            $map[$type] = PermissionCatalog::assignableRoles($orgId, $type)
                ->map(fn ($role) => [
                    'name' => $role->name,
                    'label' => $role->display_name,
                    'is_system' => (bool) $role->is_system,
                ])
                ->values()
                ->all();
        }

        return $map;
    }

    public function index(Request $request, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $allowedTypes = $this->allowedStaffTypes();

        $query = Clinic::query()
            ->where('parent_id', $orgId)
            ->whereIn('app_type', $allowedTypes)
            ->with('roles')
            ->latest();

        if ($request->filled('app_type')) {
            $query->where('app_type', (int) $request->app_type);
        }
        if ($request->filled('status') && in_array($request->status, ['0', '1'], true)) {
            $query->where('status', (int) $request->status);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 20, 50], true)) {
            $perPage = 10;
        }

        $staff = $query->paginate($perPage)->withQueryString();
        $appTypes = AppType::whereIn('id', $allowedTypes)->orderBy('id')->get();

        $statsBase = Clinic::query()
            ->where('parent_id', $orgId)
            ->whereIn('app_type', $allowedTypes);

        $byType = (clone $statsBase)
            ->selectRaw('app_type, COUNT(*) as total')
            ->groupBy('app_type')
            ->pluck('total', 'app_type');

        $countType = static function (array $types) use ($byType): int {
            $sum = 0;
            foreach ($types as $type) {
                $sum += (int) ($byType[$type] ?? 0);
            }

            return $sum;
        };

        $stats = [
            'total' => (clone $statsBase)->count(),
            'active' => (clone $statsBase)->where('status', 1)->count(),
            'inactive' => (clone $statsBase)->where('status', '!=', 1)->count(),
            'clinic_admins' => $countType([AppTypeId::CLINIC_ADMIN]),
            'reception' => $countType([AppTypeId::RECEPTION]),
            'with_role' => (clone $statsBase)->whereHas('roles')->count(),
        ];

        return view('clinic.staff.index', compact('staff', 'appTypes', 'orgId', 'stats'));
    }

    public function create(ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $allowedTypes = $this->allowedStaffTypes();
        $appTypes = AppType::whereIn('id', $allowedTypes)->orderBy('id')->get();
        $rolesByAppType = $this->rolesByAppType($orgId, $allowedTypes);
        $defaultRoles = collect($allowedTypes)
            ->mapWithKeys(fn ($type) => [(int) $type => PermissionCatalog::defaultRoleFor((int) $type)])
            ->all();

        return view('clinic.staff.create', compact('appTypes', 'rolesByAppType', 'defaultRoles', 'orgId'));
    }

    public function store(Request $request, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $allowedTypes = $this->allowedStaffTypes();

        $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:255|unique:clinics,email',
            'phone' => 'nullable|string|max:50',
            'password' => 'required|string|min:6',
            'app_type' => ['required', Rule::in($allowedTypes)],
            'role' => 'nullable|string',
            'status' => 'required|in:1,0',
        ]);

        $appType = (int) $request->app_type;
        $roleName = PermissionCatalog::resolveRoleNameForStaff($orgId, $appType, $request->role ?: null);

        $staff = Clinic::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'app_type' => $appType,
            'parent_id' => $orgId,
            'status' => (int) $request->status,
            'jwt_token' => Str::random(75),
        ]);

        $staff->syncPrimaryRole($roleName);

        return redirect()->route('clinic.staff.index')->with('success', trans('messages.Added'));
    }

    public function edit($id, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $allowedTypes = $this->allowedStaffTypes();
        $staff = Clinic::where('parent_id', $orgId)
            ->whereIn('app_type', $allowedTypes)
            ->where('id', $id)
            ->with('roles')
            ->firstOrFail();

        $appTypes = AppType::whereIn('id', $allowedTypes)->orderBy('id')->get();
        $rolesByAppType = $this->rolesByAppType($orgId, $allowedTypes);
        $defaultRoles = collect($allowedTypes)
            ->mapWithKeys(fn ($type) => [(int) $type => PermissionCatalog::defaultRoleFor((int) $type)])
            ->all();

        return view('clinic.staff.edit', compact('staff', 'appTypes', 'rolesByAppType', 'defaultRoles', 'orgId'));
    }

    public function update(Request $request, $id, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $allowedTypes = $this->allowedStaffTypes();
        $staff = Clinic::where('parent_id', $orgId)
            ->whereIn('app_type', $allowedTypes)
            ->where('id', $id)
            ->firstOrFail();

        $request->validate([
            'name' => 'required|string|max:191',
            'email' => ['required', 'email', 'max:255', Rule::unique('clinics', 'email')->ignore($staff->id)],
            'phone' => 'nullable|string|max:50',
            'password' => 'nullable|string|min:6',
            'app_type' => ['required', Rule::in($allowedTypes)],
            'role' => 'nullable|string',
            'status' => 'required|in:1,0',
        ]);

        $appType = (int) $request->app_type;
        $appTypeChanged = (int) $staff->app_type !== $appType;

        $staff->name = $request->name;
        $staff->email = $request->email;
        $staff->phone = $request->phone;
        $staff->app_type = $appType;
        $staff->status = (int) $request->status;
        if ($request->filled('password')) {
            $staff->password = Hash::make($request->password);
        }
        $staff->save();

        if ($request->filled('role') || $appTypeChanged) {
            $roleName = PermissionCatalog::resolveRoleNameForStaff(
                $orgId,
                $appType,
                $request->filled('role') ? $request->role : null
            );
            $staff->syncPrimaryRole($roleName);
        }

        return redirect()->route('clinic.staff.index')->with('success', trans('messages.updated'));
    }

    public function destroy($id, ClinicContext $ctx)
    {
        $orgId = $this->orgId($ctx);
        $allowedTypes = $this->allowedStaffTypes();
        $staff = Clinic::where('parent_id', $orgId)
            ->whereIn('app_type', $allowedTypes)
            ->where('id', $id)
            ->firstOrFail();

        $staff->syncRoles([]);
        $staff->delete();

        return redirect()->route('clinic.staff.index')->with('success', trans('messages.deleted'));
    }
}
