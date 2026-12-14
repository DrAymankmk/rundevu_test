<?php

namespace App\Http\Middleware;

use App\Models\Clinic;
use App\Support\Authz;
use Closure;
use Illuminate\Http\Request;

/**
 * Soft/hard permission gate controlled by config('authz.enforce_permissions').
 * Usage: middleware('permission:roles.manage')
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, ...$permissions)
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        if ($user instanceof Clinic && Authz::isEnvSuperAdmin($user)) {
            return $next($request);
        }

        $needed = [];
        foreach ($permissions as $chunk) {
            foreach (explode('|', (string) $chunk) as $permission) {
                $permission = trim($permission);
                if ($permission !== '') {
                    $needed[] = $permission;
                }
            }
        }

        if ($needed === []) {
            return $next($request);
        }

        $allowed = false;
        foreach ($needed as $permission) {
            if ($user->can($permission)) {
                $allowed = true;
                break;
            }
        }

        if ($allowed) {
            return $next($request);
        }

        if (! config('authz.enforce_permissions', false)) {
            // Soft mode: allow but mark for auditing / gradual rollout.
            return $next($request);
        }

        abort(403, 'Missing required permission.');
    }
}
