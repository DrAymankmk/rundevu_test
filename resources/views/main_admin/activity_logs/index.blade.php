@extends('layout_new.mainlayout')

@section('content')
<div class="page-wrapper" style="padding:20px">
    <div class="row mb-3">
        <div class="col-12">
            <h4 class="page-title mb-1">{{ __('activity_logs.title') }}</h4>
            <p class="text-muted mb-0">{{ __('activity_logs.subtitle_platform') }}</p>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">{{ __('activity_logs.search') }}</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" autofocus>
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('activity_logs.module') }}</label>
                    <select name="module" class="form-select">
                        <option value="">{{ __('activity_logs.all_modules') }}</option>
                        @foreach($modules as $key => $label)
                            <option value="{{ $key }}" @if(request('module')===$key) selected @endif>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('activity_logs.action') }}</label>
                    <select name="action" class="form-select">
                        <option value="">{{ __('activity_logs.all_actions') }}</option>
                        @foreach($actions as $key => $label)
                            <option value="{{ $key }}" @if(request('action')===$key) selected @endif>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('activity_logs.from') }}</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('activity_logs.to') }}</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control">
                </div>
                <div class="col-12 d-flex gap-2 mt-2">
                    <button class="btn btn-primary" type="submit">{{ __('activity_logs.filter') }}</button>
                    <a class="btn btn-outline-secondary" href="{{ route('activity-logs.index') }}">{{ __('activity_logs.reset') }}</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>{{ __('activity_logs.time') }}</th>
                    <th>{{ __('activity_logs.actor') }}</th>
                    <th>{{ __('activity_logs.module') }}</th>
                    <th>{{ __('activity_logs.action') }}</th>
                    <th>{{ __('activity_logs.description') }}</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-nowrap">{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</td>
                        <td>
                            <div>{{ $log->actor_name ?: '—' }}</div>
                            <small class="text-muted">{{ $log->actor_role }}</small>
                        </td>
                        <td><span class="badge bg-light text-dark">{{ $log->module_label }}</span></td>
                        <td>{{ $log->verb_label }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($log->readable_description, 120) }}</td>
                        <td><a href="{{ route('activity-logs.show', $log->id) }}" class="btn btn-sm btn-outline-primary">{{ __('activity_logs.details') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('activity_logs.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
