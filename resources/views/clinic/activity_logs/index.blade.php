@extends('includes_admin.mainlayout')

@section('styles')
<link rel="stylesheet" href="{{ asset('admin/css/select2.css') }}">
<style>
    .activity-logs-filters .select2-container { width: 100% !important; }
    .activity-logs-filters .select2-container .select2-selection--single {
        min-height: 38px;
        border: 1px solid #ced4da;
        border-radius: .25rem;
        padding-top: 4px;
    }
</style>
@endsection

@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="page-title">{{ __('activity_logs.title') }}</h3>
                    <p class="text-muted mb-0">{{ __('activity_logs.subtitle_clinic') }}</p>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body activity-logs-filters">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">{{ __('activity_logs.search') }}</label>
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control" autofocus>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">{{ __('activity_logs.actor') }}</label>
                        <select name="actor_id" id="actorSelect" class="form-control">
                            <option value="">{{ __('activity_logs.all_actors') }}</option>
                            @foreach($actorGroups as $group)
                                <optgroup label="{{ $group['title'] }}">
                                    @foreach($group['actors'] as $actor)
                                        <option value="{{ $actor->id }}" @if((string) request('actor_id') === (string) $actor->id) selected @endif>{{ $actor->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('activity_logs.module') }}</label>
                        <select name="module" class="form-control">
                            <option value="">{{ __('activity_logs.all_modules') }}</option>
                            @foreach($modules as $key => $label)
                                <option value="{{ $key }}" @if(request('module')===$key) selected @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('activity_logs.action') }}</label>
                        <select name="action" class="form-control">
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
                    <div class="col-12 mt-2">
                        <button class="btn btn-primary" type="submit">{{ __('activity_logs.filter') }}</button>
                        <a class="btn btn-secondary" href="{{ route('clinic.activity-logs.index') }}">{{ __('activity_logs.reset') }}</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-striped custom-table">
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
                            <td>{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $log->actor_name ?: '—' }}<br><small>{{ $log->actor_role }}</small></td>
                            <td>{{ $log->module_label }}</td>
                            <td>{{ $log->verb_label }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($log->readable_description, 120) }}</td>
                            <td><a href="{{ route('clinic.activity-logs.show', $log->id) }}" class="btn btn-sm btn-primary">{{ __('activity_logs.details') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center">{{ __('activity_logs.empty') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('admin/js/select2/select2.full.min.js') }}"></script>
<script>
(function () {
    if (!window.jQuery || !jQuery.fn.select2) return;
    jQuery('#actorSelect').select2({
        width: '100%',
        placeholder: @json(__('activity_logs.all_actors')),
        allowClear: true,
        matcher: function (params, data) {
            if (jQuery.trim(params.term || '') === '') {
                return data;
            }
            if (typeof data.text === 'undefined') {
                return null;
            }
            var term = params.term.toLowerCase();
            if (data.text.toLowerCase().indexOf(term) > -1) {
                return data;
            }
            if (data.children && data.children.length) {
                var matched = [];
                for (var i = 0; i < data.children.length; i++) {
                    if ((data.children[i].text || '').toLowerCase().indexOf(term) > -1) {
                        matched.push(data.children[i]);
                    }
                }
                if (matched.length) {
                    var group = jQuery.extend(true, {}, data);
                    group.children = matched;
                    return group;
                }
            }
            return null;
        }
    });
})();
</script>
@endpush
