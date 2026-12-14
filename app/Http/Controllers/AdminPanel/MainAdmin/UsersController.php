<?php

namespace App\Http\Controllers\AdminPanel\MainAdmin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\Role;
use App\Support\AppType as AppTypeId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsersController extends Controller
{
    protected function adminsQuery()
    {
        return Clinic::query()
            ->where('app_type', AppTypeId::PLATFORM_ADMIN)
            ->with('roles')
            ->latest();
    }

    protected function platformRoles()
    {
        // Only roles meant for platform administrators (not clinic staff templates).
        return Role::global()
            ->where('status', 1)
            ->where(function ($q) {
                $q->where('name', 'super_admin')
                    ->orWhere('is_system', 0);
            })
            ->orderBy('name')
            ->get();
    }

    protected function adminFieldAttributes(): array
    {
        return [
            'name' => __('admin.Name'),
            'email' => __('admin.email'),
            'phone' => __('admin.phone'),
            'password' => __('admin.password'),
            'role' => __('admin.Role'),
            'status' => __('admin.Status'),
        ];
    }

    public function index(Request $request)
    {
        $query = $this->adminsQuery();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status') && in_array((string) $request->status, ['0', '1'], true)) {
            $query->where('status', (int) $request->status);
        }

        $users = $query->paginate(20)->withQueryString();
        $roles = $this->platformRoles();

        return view('main_admin.admins.index', compact('users', 'roles'));
    }

    public function create()
    {
        $roles = $this->platformRoles();

        return view('main_admin.admins.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:255|unique:clinics,email',
            'phone' => 'nullable|string|max:50',
            'password' => 'required|string|min:6',
            'role' => 'required|string',
            'status' => 'required|in:1,0',
        ], [], $this->adminFieldAttributes());

        $role = Role::global()->where('name', $request->role)->first();
        abort_unless($role, 422);

        $admin = Clinic::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'app_type' => AppTypeId::PLATFORM_ADMIN,
            'parent_id' => null,
            'status' => (int) $request->status,
        ]);

        $admin->syncPrimaryRole($request->role);

        return redirect()->route('users')->with('success', trans('messages.Added'));
    }

    public function edit_user($id)
    {
        $user = $this->adminsQuery()->where('id', $id)->firstOrFail();
        $roles = $this->platformRoles();

        return view('main_admin.admins.edit', compact('user', 'roles'));
    }

    public function update_user($id, Request $request)
    {
        $user = $this->adminsQuery()->where('id', $id)->firstOrFail();

        $request->validate([
            'name' => 'required|string|max:191',
            'email' => ['required', 'email', 'max:255', Rule::unique('clinics', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:50',
            'password' => 'nullable|string|min:6',
            'role' => 'required|string',
            'status' => 'required|in:1,0',
        ], [], $this->adminFieldAttributes());

        $role = Role::global()->where('name', $request->role)->first();
        abort_unless($role, 422);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->status = (int) $request->status;
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }
        $user->save();

        $user->syncPrimaryRole($request->role);

        return redirect()->route('users')->with('success', trans('messages.updated'));
    }

    public function destroy_user($id)
    {
        $user = $this->adminsQuery()->where('id', $id)->firstOrFail();

        if ((int) auth()->id() === (int) $user->id) {
            return redirect()->back()->withErrors(['user' => __('authz.cannot_delete_self')]);
        }

        $user->syncRoles([]);
        $user->delete();

        session()->flash('success', trans('messages.deleted'));

        return redirect()->route('users');
    }

    public function delete_user($id)
    {
        $user = $this->adminsQuery()->where('id', $id)->first();
        if (! $user) {
            return response()->json(['status' => false, 'message' => __('authz.admin_not_found')], 404);
        }

        if ((int) auth()->id() === (int) $user->id) {
            return response()->json(['status' => false, 'message' => __('authz.cannot_delete_self')], 422);
        }

        $user->syncRoles([]);
        $user->delete();

        return response()->json(['status' => true, 'message' => trans('messages.deleted')]);
    }
}
