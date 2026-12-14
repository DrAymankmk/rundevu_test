@extends('includes_admin.mainlayout')

@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="page-title">{{ __('activity_logs.details') }}</h3>
                <p class="text-muted mb-0">#{{ $log->id }} — {{ $log->module_label }} / {{ $log->verb_label }}</p>
            </div>
            <a href="{{ route('clinic.activity-logs.index') }}" class="btn btn-secondary">{{ __('activity_logs.back') }}</a>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3"><strong>{{ __('activity_logs.time') }}</strong><div>{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</div></div>
                    <div class="col-md-3"><strong>{{ __('activity_logs.actor') }}</strong><div>{{ $log->actor_name ?: '—' }}</div></div>
                    <div class="col-md-3"><strong>{{ __('activity_logs.module') }}</strong><div>{{ $log->module_label }}</div></div>
                    <div class="col-md-3"><strong>IP</strong><div>{{ $log->ip }}</div></div>
                </div>
                <hr>
                <p class="mb-0" style="font-size:1.1rem">{{ $log->readable_description }}</p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">{{ __('activity_logs.properties') }}</div>
            <div class="card-body">
                @include('activity_logs._properties', ['log' => $log])
            </div>
        </div>
    </div>
</div>
@endsection
