<?php

namespace App\Http\Middleware;

use App\Services\Activity\ActivityLogger;
use App\Services\Auth\ClinicContext;
use App\Support\ActivityLogPresenter;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Captures successful admin mutations (CUD + legacy GET status toggles).
 */
class LogAdminActivity
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (! config('activity_log.enabled', true)) {
            return $response;
        }

        try {
            if ($this->shouldLog($request, $response)) {
                $this->writeLog($request, $response);
            }
        } catch (Throwable $e) {
            // Never break the response.
        }

        return $response;
    }

    protected function shouldLog(Request $request, $response): bool
    {
        if (! auth()->check()) {
            return false;
        }

        // Never log mobile / public API traffic — dashboard admin only.
        if ($this->isApiRequest($request)) {
            return false;
        }
        foreach (config('activity_log.exclude_paths', []) as $pattern) {
            if ($request->is($pattern)) {
                return false;
            }
        }

        $status = $response instanceof Response ? $response->getStatusCode() : 200;
        if ($status < 200 || $status >= 400) {
            return false;
        }

        $routeName = optional($request->route())->getName();
        if ($routeName && $this->isExcluded($routeName)) {
            return false;
        }

        $method = strtoupper($request->method());
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return true;
        }

        if ($method === 'GET' && $routeName) {
            foreach (config('activity_log.get_mutation_name_patterns', []) as $pattern) {
                if (Str::contains($routeName, $pattern)) {
                    // Avoid logging pure create/edit form pages.
                    if (Str::endsWith($routeName, ['.create', '.edit', '.index', '.show', '.data'])) {
                        return false;
                    }

                    return true;
                }
            }
        }

        return false;
    }

    protected function isExcluded(string $routeName): bool
    {
        foreach (config('activity_log.exclude_routes', []) as $pattern) {
            if (Str::is($pattern, $routeName)) {
                return true;
            }
        }

        return false;
    }

    protected function writeLog(Request $request, $response): void
    {
        $routeName = optional($request->route())->getName() ?: 'admin.unknown';
        $module = $this->resolveModule($routeName);
        $verb = $this->resolveVerb($request, $routeName);
        $action = $module.'.'.$verb;

        $orgOverride = $this->guessOrgId($request, $module);
        $extra = [
            'status' => $response instanceof Response ? $response->getStatusCode() : null,
        ];
        $params = $request->route() ? $request->route()->parameters() : [];
        $simpleParams = [];
        foreach ($params as $key => $value) {
            if (is_object($value)) {
                continue;
            }
            $simpleParams[$key] = $value;
        }
        if ($simpleParams !== []) {
            $extra['route_params'] = $simpleParams;
        }

        $description = ActivityLogPresenter::descriptionFor($action, $module, [
            'input' => $request->except([
                '_token', '_method', 'password', 'password_confirmation', 'current_password',
            ]),
        ]);

        app(ActivityLogger::class)->fromRequest(
            $action,
            $module,
            $description,
            $extra,
            $orgOverride
        );
    }

    protected function isApiRequest(Request $request): bool
    {
        if ($request->is('api') || $request->is('api/*')) {
            return true;
        }

        $route = $request->route();
        if ($route) {
            $action = $route->getActionName();
            if (is_string($action) && (
                Str::contains($action, '\\API\\')
                || Str::contains($action, '\\Api\\')
                || Str::startsWith(ltrim((string) ($route->getAction('namespace') ?? ''), '\\'), 'API')
            )) {
                return true;
            }
        }

        return false;
    }

    protected function resolveModule(string $routeName): string
    {
        $map = config('activity_log.route_module_map', []);
        foreach ($map as $needle => $module) {
            if (Str::contains($routeName, $needle) || Str::startsWith($routeName, rtrim($needle, '.'))) {
                return $module;
            }
        }

        $parts = explode('.', $routeName);

        return Str::snake($parts[0] ?? 'admin');
    }

    protected function resolveVerb(Request $request, string $routeName): string
    {
        $name = strtolower($routeName);
        if (Str::contains($name, ['destroy', 'delete'])) {
            return 'deleted';
        }
        if (Str::contains($name, ['cancel'])) {
            return 'cancelled';
        }
        if (Str::contains($name, ['complete'])) {
            return 'completed';
        }
        if (Str::contains($name, ['refund'])) {
            return 'refunded';
        }
        if (Str::contains($name, ['dispense'])) {
            return 'dispensed';
        }
        if (Str::contains($name, ['status', 'toggle'])) {
            return 'status_changed';
        }
        if (Str::contains($name, ['store', 'create', 'add'])) {
            return 'created';
        }
        if (Str::contains($name, ['update', 'edit', 'save'])) {
            return 'updated';
        }

        $method = strtoupper($request->method());
        if ($method === 'POST') {
            return 'created';
        }
        if (in_array($method, ['PUT', 'PATCH'], true)) {
            return 'updated';
        }
        if ($method === 'DELETE') {
            return 'deleted';
        }

        return 'mutated';
    }

    /**
     * When platform admin mutates a specific clinic, stamp that clinic as org_id.
     */
    protected function guessOrgId(Request $request, string $module): ?int
    {
        $ctx = app(ClinicContext::class);
        if (! $ctx->isPlatformAdmin()) {
            return $ctx->orgId();
        }

        if ($module === 'clinics') {
            $params = $request->route() ? $request->route()->parameters() : [];
            foreach (['id', 'clinic_id', 'clinic'] as $key) {
                if (! empty($params[$key])) {
                    $value = $params[$key];
                    if (is_object($value) && isset($value->id)) {
                        return (int) $value->id;
                    }
                    if (is_numeric($value)) {
                        return (int) $value;
                    }
                }
            }
        }

        return null;
    }
}
