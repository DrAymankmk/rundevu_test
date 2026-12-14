@extends('includes_admin.mainlayout')

@section('styles')
    <style>
        .staff-page .staff-kpi {
            border: 1px solid #EEF0F6;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .staff-page .staff-kpi:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 55, 164, .08);
        }
        .staff-page .staff-kpi-label { color: #6B7280; font-size: 13px; margin-bottom: .2rem; }
        .staff-page .staff-kpi-value { font-size: 1.45rem; font-weight: 800; color: #111827; line-height: 1.2; margin: 0; }
        .staff-page .staff-kpi-sub { font-size: 12px; color: #8A94A6; margin-top: .35rem; }
        .staff-page .staff-kpi-icon {
            width: 42px; height: 42px; border-radius: 12px;
            display: inline-flex; align-items: center; justify-content: center;
            background: var(--tone-bg, #EEF0FF); color: var(--tone, #2E37A4);
            font-size: 18px; flex-shrink: 0;
        }
        .staff-page .adm-tone-primary { --tone: #2E37A4; --tone-bg: #EEF0FF; }
        .staff-page .adm-tone-success { --tone: #16A34A; --tone-bg: #EAF8EF; }
        .staff-page .adm-tone-info { --tone: #0284C7; --tone-bg: #E6F5FC; }
        .staff-page .adm-tone-warning { --tone: #D97706; --tone-bg: #FEF5E6; }
        .staff-page .adm-tone-danger { --tone: #DC2626; --tone-bg: #FDECEC; }
        .staff-page .adm-tone-purple { --tone: #7C3AED; --tone-bg: #F3EDFF; }

        .staff-page .staff-toolbar {
            background: #fff;
            border: 1px solid #EEF0F6;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .03);
        }
        .staff-page .staff-toolbar .form-control,
        .staff-page .staff-toolbar .form-select {
            min-height: 42px;
            border-radius: 10px;
            border-color: #E5E7EB;
        }
        .staff-page .staff-toolbar .input-group-text {
            background: #F8FAFC;
            border-color: #E5E7EB;
            border-radius: 10px 0 0 10px;
            color: #6B7280;
        }
        [dir="rtl"] .staff-page .staff-toolbar .input-group-text {
            border-radius: 0 10px 10px 0;
        }
        .staff-page .staff-toolbar .input-group .form-control {
            border-radius: 0 10px 10px 0;
        }
        [dir="rtl"] .staff-page .staff-toolbar .input-group .form-control {
            border-radius: 10px 0 0 10px;
        }

        .staff-page .btn-staff-primary {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            min-height: 42px;
            padding: .55rem 1.1rem;
            border-radius: 10px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(46, 55, 164, .22);
        }
        .staff-page .btn-staff-filter {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            min-height: 42px;
            border-radius: 10px;
            font-weight: 600;
        }
        .staff-page .btn-staff-clear {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .35rem;
            min-height: 42px;
            border-radius: 10px;
            color: #6B7280;
            background: #F8FAFC;
            border: 1px solid #E5E7EB;
        }
        .staff-page .btn-staff-clear:hover {
            background: #EEF2FF;
            color: #2E37A4;
            border-color: #C7D2FE;
        }

        .staff-page .staff-table-card {
            border: 1px solid #EEF0F6;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .03);
        }
        .staff-page .staff-table-card .card-body { padding: 0; }
        .staff-page .staff-table {
            margin: 0 !important;
        }
        .staff-page .staff-table thead th {
            background: #F8FBFF;
            font-size: 12px;
            letter-spacing: .02em;
            text-transform: uppercase;
            color: #64748B;
            font-weight: 700;
            border-bottom: 1px solid #EEF0F6 !important;
            padding: 14px 18px;
            white-space: nowrap;
        }
        .staff-page .staff-table tbody td {
            padding: 14px 18px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }
        .staff-page .staff-table tbody tr {
            transition: background-color .12s ease;
        }
        .staff-page .staff-table tbody tr:hover {
            background: #F8FAFC;
        }
        .staff-page .staff-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .staff-page .staff-avatar {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: .02em;
            flex-shrink: 0;
            background: var(--tone-bg, #EEF0FF);
            color: var(--tone, #2E37A4);
        }
        .staff-page .staff-name {
            font-weight: 700;
            color: #111827;
            line-height: 1.25;
        }
        .staff-page .staff-meta {
            font-size: 12.5px;
            color: #8A94A6;
            line-height: 1.35;
            margin-top: 2px;
        }

        .staff-page .staff-badge {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            padding: .28rem .65rem;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.2;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .staff-page .staff-badge.tone-primary { background: #EEF0FF; color: #2E37A4; border-color: #D8DCFF; }
        .staff-page .staff-badge.tone-success { background: #EAF8EF; color: #15803D; border-color: #BBF7D0; }
        .staff-page .staff-badge.tone-danger { background: #FDECEC; color: #B91C1C; border-color: #FECACA; }
        .staff-page .staff-badge.tone-purple { background: #F3EDFF; color: #6D28D9; border-color: #E9D5FF; }
        .staff-page .staff-badge.tone-info { background: #E6F5FC; color: #0369A1; border-color: #BAE6FD; }
        .staff-page .staff-badge.tone-muted { background: #F3F4F6; color: #6B7280; border-color: #E5E7EB; }

        .staff-page .staff-actions {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
        }
        .staff-page .btn-action {
            width: 36px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            border: 1px solid transparent;
            transition: all .15s ease;
            line-height: 1;
        }
        .staff-page .btn-action-edit {
            background: #EEF0FF;
            color: #2E37A4;
            border-color: #D8DCFF;
        }
        .staff-page .btn-action-edit:hover {
            background: #2E37A4;
            color: #fff;
            border-color: #2E37A4;
        }
        .staff-page .btn-action-delete {
            background: #FDECEC;
            color: #DC2626;
            border-color: #FECACA;
        }
        .staff-page .btn-action-delete:hover {
            background: #DC2626;
            color: #fff;
            border-color: #DC2626;
        }

        .staff-page .staff-empty {
            padding: 3.25rem 1.5rem;
            text-align: center;
        }
        .staff-page .staff-empty-icon {
            width: 64px;
            height: 64px;
            border-radius: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #EEF0FF;
            color: #2E37A4;
            font-size: 26px;
            margin-bottom: 1rem;
        }
        .staff-page .staff-empty h5 {
            font-weight: 700;
            color: #111827;
            margin-bottom: .35rem;
        }
        .staff-page .staff-empty p {
            color: #8A94A6;
            margin-bottom: 1.1rem;
        }

        .staff-page .staff-footer {
            padding: 14px 18px;
            border-top: 1px solid #EEF0F6;
            background: #FCFCFD;
        }
    </style>
@endsection

@section('content')
@php
    $fmt = fn ($v) => number_format((float) $v);
    $filtersActive = request()->filled('q') || request()->filled('app_type') || request()->filled('status');
    $staffKpis = [
        ['icon' => 'fa-users', 'tone' => 'primary', 'label' => trans('authz.staff_total'), 'value' => $fmt($stats['total'] ?? 0), 'sub' => $fmt($stats['with_role'] ?? 0) . ' ' . trans('authz.staff_with_role')],
        ['icon' => 'fa-user-check', 'tone' => 'success', 'label' => trans('authz.staff_active'), 'value' => $fmt($stats['active'] ?? 0), 'sub' => $fmt($stats['inactive'] ?? 0) . ' ' . trans('authz.staff_inactive')],
        ['icon' => 'fa-user-shield', 'tone' => 'danger', 'label' => trans('authz.staff_clinic_admins'), 'value' => $fmt($stats['clinic_admins'] ?? 0), 'sub' => null],
        ['icon' => 'fa-headset', 'tone' => 'purple', 'label' => trans('authz.staff_reception'), 'value' => $fmt($stats['reception'] ?? 0), 'sub' => null],
    ];

    $typeTone = function ($appType) {
        return match ((int) $appType) {
            \App\Support\AppType::CLINIC_ADMIN, \App\Support\AppType::CLINIC, \App\Support\AppType::BRANCH => 'danger',
            \App\Support\AppType::RECEPTION => 'purple',
            \App\Support\AppType::DOCTOR => 'info',
            \App\Support\AppType::NURSING => 'success',
            default => 'primary',
        };
    };

    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $letters !== '' ? $letters : '?';
    };
@endphp

<div class="page-wrapper staff-page">
    <div class="content">
        <div class="page-header">
            <div class="row align-items-center g-3">
                <div class="col">
                    <h3 class="page-title mb-1">
                        @lang('authz.clinic_staff')
                        <span class="staff-badge tone-primary ms-1 align-middle">{{ $staff->total() }} @lang('authz.staff_count')</span>
                    </h3>
                </div>
                <div class="col-auto">
                    <a href="{{ route('clinic.staff.create') }}" class="btn btn-primary btn-staff-primary">
                        <i class="fa fa-plus"></i>
                        <span>@lang('authz.add_staff')</span>
                    </a>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="staff-stats mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0"><i class="fa fa-chart-bar me-1"></i>@lang('main.statistics')</h5>
            </div>
            <div class="row g-3">
                @foreach($staffKpis as $kpi)
                    <div class="col-6 col-md-4 col-xl-3">
                        <div class="card staff-kpi adm-tone-{{ $kpi['tone'] }} h-100 mb-0">
                            <div class="card-body">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div>
                                        <p class="staff-kpi-label mb-1">{{ $kpi['label'] }}</p>
                                        <h4 class="staff-kpi-value">{{ $kpi['value'] }}</h4>
                                        @if(!empty($kpi['sub']))
                                            <p class="staff-kpi-sub mb-0">{{ $kpi['sub'] }}</p>
                                        @endif
                                    </div>
                                    <span class="staff-kpi-icon"><i class="fa {{ $kpi['icon'] }}"></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <form method="GET" class="staff-toolbar mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-lg-4">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-search"></i></span>
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="@lang('authz.search_staff')">
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <select name="app_type" class="form-control">
                        <option value="">@lang('authz.all_types')</option>
                        @foreach($appTypes as $type)
                            <option value="{{ $type->id }}" @if((string) request('app_type') === (string) $type->id) selected @endif>
                                {{ app()->getLocale()=='ar' ? $type->name_ar : $type->name_en }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <select name="status" class="form-control">
                        <option value="">@lang('admin.Status')</option>
                        <option value="1" @if(request('status') === '1') selected @endif>@lang('admin.Active')</option>
                        <option value="0" @if(request('status') === '0') selected @endif>@lang('admin.Inactive')</option>
                    </select>
                </div>
                <div class="col-6 col-md-2 col-lg-1">
                    <select name="per_page" class="form-control" title="@lang('authz.per_page')">
                        @foreach([10, 20, 50] as $size)
                            <option value="{{ $size }}" @if((int) request('per_page', 10) === $size) selected @endif>
                                {{ $size }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-6 col-lg-3">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-staff-filter flex-grow-1">
                            <i class="fa fa-filter"></i>
                            <span>@lang('admin.Filter')</span>
                        </button>
                        @if($filtersActive)
                            <a href="{{ route('clinic.staff.index') }}" class="btn btn-staff-clear" title="@lang('authz.clear_filters')">
                                <i class="fa fa-times"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        <div class="card staff-table-card mb-0">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table staff-table mb-0">
                        <thead>
                        <tr>
                            <th>@lang('admin.Name')</th>
                            <th>@lang('authz.app_type')</th>
                            <th>@lang('admin.Role')</th>
                            <th>@lang('admin.Status')</th>
                            <th class="text-end">@lang('admin.Actions')</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($staff as $member)
                            @php
                                $tone = $typeTone($member->app_type);
                                $roleLabels = $member->roles->map(fn ($role) => $role->display_name)->filter()->values();
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="staff-avatar adm-tone-{{ $tone }}">{{ $initials($member->name) }}</span>
                                        <div class="min-w-0">
                                            <div class="staff-name text-truncate">{{ $member->name }}</div>
                                            <div class="staff-meta text-truncate">
                                                <i class="fa fa-envelope me-1"></i>{{ $member->email }}
                                                @if($member->phone)
                                                    <span class="mx-1">·</span>
                                                    <i class="fa fa-phone me-1"></i>{{ $member->phone }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="staff-badge tone-{{ $tone }}">
                                        {{ \App\Models\Clinic::app_type_account($member->app_type) }}
                                    </span>
                                </td>
                                <td>
                                    @if($roleLabels->isNotEmpty())
                                        @foreach($roleLabels as $label)
                                            <span class="staff-badge tone-info mb-1">{{ $label }}</span>
                                        @endforeach
                                    @else
                                        <span class="staff-badge tone-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if((int) $member->status === 1)
                                        <span class="staff-badge tone-success">
                                            <i class="fa fa-circle" style="font-size:7px"></i>
                                            @lang('admin.Active')
                                        </span>
                                    @else
                                        <span class="staff-badge tone-muted">
                                            <i class="fa fa-circle" style="font-size:7px"></i>
                                            @lang('admin.Inactive')
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="staff-actions justify-content-end">
                                        <a href="{{ route('clinic.staff.edit', $member->id) }}"
                                           class="btn btn-action btn-action-edit"
                                           title="@lang('admin.Edit')"
                                           data-bs-toggle="tooltip">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                        <form action="{{ route('clinic.staff.destroy', $member->id) }}"
                                              method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('@lang('admin.Are you sure?')')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-action btn-action-delete"
                                                    title="@lang('admin.Delete')"
                                                    data-bs-toggle="tooltip">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="staff-empty">
                                        <div class="staff-empty-icon"><i class="fa fa-users"></i></div>
                                        <h5>@lang('authz.no_staff')</h5>
                                        <p>@lang('authz.no_staff_hint')</p>
                                        @if($filtersActive)
                                            <a href="{{ route('clinic.staff.index') }}" class="btn btn-staff-clear me-2">
                                                <i class="fa fa-times"></i> @lang('authz.clear_filters')
                                            </a>
                                        @endif
                                        <a href="{{ route('clinic.staff.create') }}" class="btn btn-primary btn-staff-primary">
                                            <i class="fa fa-plus"></i> @lang('authz.add_staff')
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if($staff->total() > 0)
                    <div class="staff-footer d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                        <div class="text-muted small">
                            @lang('authz.showing_results', [
                                'from' => $staff->firstItem(),
                                'to' => $staff->lastItem(),
                                'total' => $staff->total(),
                            ])
                        </div>
                        <div>
                            {{ $staff->onEachSide(1)->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        if (window.bootstrap && bootstrap.Tooltip) {
            new bootstrap.Tooltip(el);
        }
    });
</script>
@endsection
