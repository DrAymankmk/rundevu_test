<?php

namespace App\Http\Controllers\AdminPanel\MainAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\ActivityLogPresenter;
use App\Support\AppType;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * Platform dashboard logs only — never expose clinic-staff activity (privacy).
     */
    protected function platformScope($query)
    {
        return $query->where(function ($builder) {
            $builder->where('actor_app_type', AppType::PLATFORM_ADMIN)
                ->orWhere(function ($inner) {
                    // Failed login / system auth with no clinic actor
                    $inner->whereNull('actor_id')
                        ->whereNull('org_id')
                        ->where('module', 'auth');
                });
        });
    }

    public function index(Request $request)
    {
        $query = ActivityLog::query()->latest('created_at');
        $this->platformScope($query);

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
        $actions = ActivityLogPresenter::actionFilterOptions();

        return view('main_admin.activity_logs.index', compact('logs', 'modules', 'actions'));
    }

    public function show($id)
    {
        $log = $this->platformScope(ActivityLog::query())->findOrFail($id);

        return view('main_admin.activity_logs.show', compact('log'));
    }
}
