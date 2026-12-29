<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;

/**
 * Password-protected page that gives the Roles & Permissions grants back to a
 * clinic role (e.g. after a clinic admin unticked them on their own role).
 *
 * Steps: password -> clinic id -> role -> grant.
 */
class AuthzRecoveryController extends Controller
{
    /** Grants restored by this page. */
    public const PERMISSIONS = ['roles.view', 'roles.create', 'roles.update', 'roles.delete', 'roles.manage'];

    private const SESSION_KEY = 'authz_recovery_until';

    private const SESSION_MINUTES = 15;

    public function show(Request $request)
    {
        $this->ensureEnabled();

        if (! $this->unlocked($request)) {
            return view('authz_recovery', ['step' => 'password']);
        }

        $clinicId = (int) $request->query('clinic_id');
        if (! $clinicId) {
            return view('authz_recovery', ['step' => 'clinic']);
        }

        $orgId = Clinic::resolveOrganizationId($clinicId);
        $clinic = $orgId ? Clinic::find($orgId) : null;
        if (! $clinic) {
            return view('authz_recovery', ['step' => 'clinic'])
                ->withErrors(['clinic_id' => 'No clinic found with this ID.']);
        }

        $roles = Role::clinicOwned($orgId)->orderBy('name')->get();

        return view('authz_recovery', [
            'step' => 'role',
            'clinic' => $clinic,
            'clinicId' => $clinicId,
            'roles' => $roles,
        ]);
    }

    public function unlock(Request $request)
    {
        $this->ensureEnabled();

        $request->validate(['password' => ['required', 'string']]);

        if (! hash_equals((string) config('authz.recovery_password'), (string) $request->input('password'))) {
            Log::warning('authz-recovery: wrong password', ['ip' => $request->ip()]);

            return back()->withErrors(['password' => 'Wrong password.']);
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, now()->addMinutes(self::SESSION_MINUTES)->timestamp);

        return redirect()->route('authz-recovery');
    }

    public function grant(Request $request)
    {
        $this->ensureEnabled();
        abort_unless($this->unlocked($request), 403);

        $data = $request->validate([
            'clinic_id' => ['required', 'integer'],
            'role_id' => ['required', 'integer'],
        ]);

        $orgId = Clinic::resolveOrganizationId((int) $data['clinic_id']);
        abort_unless($orgId, 404);

        // The role must belong to the clinic entered in the previous step.
        $role = Role::clinicOwned($orgId)->whereKey($data['role_id'])->firstOrFail();

        $permissions = Permission::query()
            ->where('guard_name', $role->guard_name)
            ->whereIn('name', self::PERMISSIONS)
            ->get();

        $role->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Log::warning('authz-recovery: roles permissions restored', [
            'ip' => $request->ip(),
            'clinic_id' => $orgId,
            'role_id' => $role->id,
            'role' => $role->name,
            'permissions' => $permissions->pluck('name')->all(),
        ]);

        return redirect()
            ->route('authz-recovery', ['clinic_id' => $data['clinic_id']])
            ->with('success', 'Restored '.$permissions->count().' permission(s) to role "'.$role->name.'".');
    }

    public function lock(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('authz-recovery');
    }

    private function ensureEnabled(): void
    {
        abort_if((string) config('authz.recovery_password') === '', 404);
    }

    private function unlocked(Request $request): bool
    {
        return (int) $request->session()->get(self::SESSION_KEY, 0) > now()->timestamp;
    }
}
