<?php

namespace App\Http\Controllers\AdminPanel\Clinic;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Services\Auth\ClinicContext;
use App\Support\ActivityLogPresenter;
use App\Support\AppType;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request, ClinicContext $ctx)
    {
        $orgId = $ctx->orgId();
        abort_unless($orgId, 403);

        $query = ActivityLog::query()
            ->forOrg($orgId)
            ->latest('created_at');

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }
        if ($request->filled('action')) {
            $verb = (string) $request->action;
            $query->where(function ($builder) use ($verb) {
                $builder->where('action', $verb)
                    ->orWhere('action', 'like', '%.'.$verb);
            });
        }
        if ($request->filled('actor_id')) {
            $query->where('actor_id', (int) $request->actor_id);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($builder) use ($q) {
                $builder->where('description', 'like', "%{$q}%")
                    ->orWhere('actor_name', 'like', "%{$q}%")
                    ->orWhere('action', 'like', "%{$q}%");
            });
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $logs = $query->paginate(25)->withQueryString();
        $modules = collect(config('activity_log.modules', []))
            ->mapWithKeys(fn ($label, $key) => [$key => __('activity_logs.modules.'.$key) !== 'activity_logs.modules.'.$key
                ? __('activity_logs.modules.'.$key)
                : $label])
            ->all();
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $typeLabels = AppType::labels();
        $actors = Clinic::query()
            ->where(function ($q) use ($orgId) {
                $q->where('id', $orgId)->orWhere('parent_id', $orgId);
            })
            ->orderBy('app_type')
            ->orderBy('name')
            ->get(['id', 'name', 'app_type']);

        $actorGroups = $actors
            ->groupBy(fn ($actor) => (int) $actor->app_type)
            ->map(function ($group, $type) use ($typeLabels, $locale) {
                $type = (int) $type;

                return [
                    'title' => $typeLabels[$type][$locale] ?? __('activity_logs.unknown_module'),
                    'actors' => $group->values(),
                ];
            })
            ->sortBy('title')
            ->values();

        $actions = ActivityLogPresenter::actionFilterOptions();

        return view('clinic.activity_logs.index', compact('logs', 'modules', 'actorGroups', 'orgId', 'actions'));
    }

    public function show($id, ClinicContext $ctx)
    {
        $orgId = $ctx->orgId();
        abort_unless($orgId, 403);

        $log = ActivityLog::query()
            ->forOrg($orgId)
            ->findOrFail($id);

        return view('clinic.activity_logs.show', compact('log'));
    }
}
