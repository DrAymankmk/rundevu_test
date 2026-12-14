<?php

namespace App\Http\Middleware;

use App\Services\Auth\ClinicContext;
use Closure;
use Illuminate\Http\Request;

/**
 * Restrict a route group to one or more clinics.app_type values.
 * Usage: middleware('dashboard:2') or middleware('dashboard:1,7,11')
 */
class EnsureDashboardAccess
{
    public function handle(Request $request, Closure $next, ...$appTypes)
    {
        if (! config('authz.enabled', true) || ! config('authz.enforce_dashboard', true)) {
            return $next($request);
        }

        $allowed = [];
        foreach ($appTypes as $chunk) {
            foreach (explode(',', (string) $chunk) as $value) {
                $value = trim($value);
                if ($value === '') {
                    continue;
                }
                // Allow named aliases from config map
                if (! is_numeric($value) && config('authz.dashboard_aliases.' . $value)) {
                    foreach ((array) config('authz.dashboard_aliases.' . $value) as $id) {
                        $allowed[] = (int) $id;
                    }
                    continue;
                }
                $allowed[] = (int) $value;
            }
        }

        app(ClinicContext::class)->authorizeDashboard($allowed);

        return $next($request);
    }
}
