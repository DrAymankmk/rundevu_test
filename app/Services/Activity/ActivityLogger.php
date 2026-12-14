<?php

namespace App\Services\Activity;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Services\Auth\ClinicContext;
use App\Support\ActivityLogPresenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Throwable;

class ActivityLogger
{
    public function log(
        string $action,
        string $module,
        ?string $description = null,
        $subject = null,
        array $properties = [],
        ?int $orgId = null,
        ?Clinic $actor = null
    ): ?ActivityLog {
        if (! config('activity_log.enabled', true)) {
            return null;
        }

        try {
            $actor = $actor ?: $this->resolveActor();
            $resolvedOrgId = $orgId;
            if ($resolvedOrgId === null) {
                $resolvedOrgId = app(ClinicContext::class)->orgId();
            }

            $subjectType = null;
            $subjectId = null;
            if ($subject instanceof Model) {
                $subjectType = class_basename($subject);
                $subjectId = $subject->getKey();
            } elseif (is_array($subject)) {
                $subjectType = $subject['type'] ?? null;
                $subjectId = $subject['id'] ?? null;
            }

            $roleName = null;
            if ($actor) {
                try {
                    $roleName = optional($actor->roles->first())->name;
                } catch (Throwable $e) {
                    $roleName = null;
                }
            }

            return ActivityLog::create([
                'org_id' => $resolvedOrgId,
                'actor_id' => $actor ? $actor->id : null,
                'actor_app_type' => $actor ? (int) $actor->app_type : null,
                'actor_name' => $actor ? ($actor->name ?? $actor->email) : null,
                'actor_role' => $roleName,
                'action' => $action,
                'module' => $module,
                'description' => $description ?: $this->defaultDescription($action, $module),
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'properties' => $this->mask($properties),
                'ip' => Request::ip(),
                'user_agent' => substr((string) Request::userAgent(), 0, 1000),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Activity log failed: '.$e->getMessage(), [
                'action' => $action,
                'module' => $module,
            ]);

            return null;
        }
    }

    public function fromRequest(
        string $action,
        string $module,
        ?string $description = null,
        array $extraProperties = [],
        ?int $orgId = null
    ): ?ActivityLog {
        $request = request();
        $input = $this->mask($request->except([
            '_token', '_method', 'password', 'password_confirmation', 'current_password',
        ]));

        return $this->log(
            $action,
            $module,
            $description,
            null,
            array_merge([
                'method' => $request->method(),
                'route' => optional($request->route())->getName(),
                'url' => '/'.$request->path(),
                'input' => $input,
            ], $extraProperties),
            $orgId
        );
    }

    protected function resolveActor(): ?Clinic
    {
        $user = Auth::user();

        return $user instanceof Clinic ? $user : null;
    }

    protected function defaultDescription(string $action, string $module): string
    {
        return ActivityLogPresenter::descriptionFor($action, $module);
    }

    public function mask(array $data): array
    {
        $keys = array_map('strtolower', config('activity_log.mask_keys', []));

        return $this->maskRecursive($data, $keys);
    }

    protected function maskRecursive(array $data, array $keys): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $lower = is_string($key) ? strtolower($key) : $key;
            if (is_string($lower) && in_array($lower, $keys, true)) {
                $out[$key] = '***';
                continue;
            }
            if (is_array($value)) {
                $out[$key] = $this->maskRecursive($value, $keys);
                continue;
            }
            if (is_object($value)) {
                continue;
            }
            $out[$key] = $value;
        }

        return $out;
    }
}
