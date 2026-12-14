@extends('includes_admin.mainlayout')

@section('styles')
    <style>
        .roles-page .roles-kpi {
            border: 1px solid #EEF0F6;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .roles-page .roles-kpi:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 55, 164, .08);
        }
        .roles-page .roles-kpi-label { color: #6B7280; font-size: 13px; margin-bottom: .2rem; }
        .roles-page .roles-kpi-value { font-size: 1.45rem; font-weight: 800; color: #111827; line-height: 1.2; margin: 0; }
        .roles-page .roles-kpi-icon {
            width: 42px; height: 42px; border-radius: 12px;
            display: inline-flex; align-items: center; justify-content: center;
            background: var(--tone-bg, #EEF0FF); color: var(--tone, #2E37A4);
            font-size: 18px; flex-shrink: 0;
        }
        .roles-page .adm-tone-primary { --tone: #2E37A4; --tone-bg: #EEF0FF; }
        .roles-page .adm-tone-success { --tone: #16A34A; --tone-bg: #EAF8EF; }
        .roles-page .adm-tone-info { --tone: #0284C7; --tone-bg: #E6F5FC; }
        .roles-page .adm-tone-warning { --tone: #D97706; --tone-bg: #FEF5E6; }
        .roles-page .adm-tone-danger { --tone: #DC2626; --tone-bg: #FDECEC; }
        .roles-page .adm-tone-purple { --tone: #7C3AED; --tone-bg: #F3EDFF; }

        .roles-page .roles-toolbar {
            background: #fff;
            border: 1px solid #EEF0F6;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .03);
        }
        .roles-page .roles-toolbar .form-control {
            min-height: 42px;
            border-radius: 10px;
            border-color: #E5E7EB;
        }
        .roles-page .roles-toolbar .input-group-text {
            background: #F8FAFC;
            border-color: #E5E7EB;
            border-radius: 10px 0 0 10px;
            color: #6B7280;
        }
        [dir="rtl"] .roles-page .roles-toolbar .input-group-text {
            border-radius: 0 10px 10px 0;
        }
        .roles-page .roles-toolbar .input-group .form-control {
            border-radius: 0 10px 10px 0;
        }
        [dir="rtl"] .roles-page .roles-toolbar .input-group .form-control {
            border-radius: 10px 0 0 10px;
        }

        .roles-page .btn-roles-primary {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            min-height: 42px;
            padding: .55rem 1.1rem;
            border-radius: 10px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(46, 55, 164, .22);
        }
        .roles-page .btn-roles-filter {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            min-height: 42px;
            border-radius: 10px;
            font-weight: 600;
        }
        .roles-page .btn-roles-clear {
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
        .roles-page .btn-roles-clear:hover {
            background: #EEF2FF;
            color: #2E37A4;
            border-color: #C7D2FE;
        }

        .roles-page .roles-table-card {
            border: 1px solid #EEF0F6;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .03);
        }
        .roles-page .roles-table-card .card-body { padding: 0; }
        .roles-page .roles-table { margin: 0 !important; }
        .roles-page .roles-table thead th {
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
        .roles-page .roles-table tbody td {
            padding: 14px 18px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }
        .roles-page .roles-table tbody tr { transition: background-color .12s ease; }
        .roles-page .roles-table tbody tr:hover { background: #F8FAFC; }
        .roles-page .roles-table tbody tr:last-child td { border-bottom: 0; }

        .roles-page .role-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
            background: var(--tone-bg, #EEF0FF);
            color: var(--tone, #2E37A4);
        }
        .roles-page .role-name {
            font-weight: 700;
            color: #111827;
            line-height: 1.25;
        }
        .roles-page .role-meta {
            font-size: 12.5px;
            color: #8A94A6;
            line-height: 1.35;
            margin-top: 2px;
            word-break: break-all;
        }

        .roles-page .role-badge {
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
        .roles-page .role-badge.tone-primary { background: #EEF0FF; color: #2E37A4; border-color: #D8DCFF; }
        .roles-page .role-badge.tone-success { background: #EAF8EF; color: #15803D; border-color: #BBF7D0; }
        .roles-page .role-badge.tone-danger { background: #FDECEC; color: #B91C1C; border-color: #FECACA; }
        .roles-page .role-badge.tone-purple { background: #F3EDFF; color: #6D28D9; border-color: #E9D5FF; }
        .roles-page .role-badge.tone-info { background: #E6F5FC; color: #0369A1; border-color: #BAE6FD; }
        .roles-page .role-badge.tone-warning { background: #FEF5E6; color: #B45309; border-color: #FDE68A; }
        .roles-page .role-badge.tone-muted { background: #F3F4F6; color: #6B7280; border-color: #E5E7EB; }

        .roles-page .role-actions {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
        }
        .roles-page .btn-action {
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
        .roles-page .btn-action-perms {
            background: #E6F5FC;
            color: #0284C7;
            border-color: #BAE6FD;
        }
        .roles-page .btn-action-perms:hover {
            background: #0284C7;
            color: #fff;
            border-color: #0284C7;
        }
        .roles-page .btn-action-edit {
            background: #EEF0FF;
            color: #2E37A4;
            border-color: #D8DCFF;
        }
        .roles-page .btn-action-edit:hover {
            background: #2E37A4;
            color: #fff;
            border-color: #2E37A4;
        }
        .roles-page .btn-action-delete {
            background: #FDECEC;
            color: #DC2626;
            border-color: #FECACA;
        }
        .roles-page .btn-action-delete:hover {
            background: #DC2626;
            color: #fff;
            border-color: #DC2626;
        }
        .roles-page .btn-action:disabled,
        .roles-page .btn-action.is-disabled {
            opacity: .45;
            pointer-events: none;
        }

        .roles-page .roles-empty {
            padding: 3.25rem 1.5rem;
            text-align: center;
        }
        .roles-page .roles-empty-icon {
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
        .roles-page .roles-empty h5 {
            font-weight: 700;
            color: #111827;
            margin-bottom: .35rem;
        }
        .roles-page .roles-empty p {
            color: #8A94A6;
            margin-bottom: 1.1rem;
            max-width: 420px;
            margin-inline: auto;
        }

        .roles-page .roles-footer {
            padding: 14px 18px;
            border-top: 1px solid #EEF0F6;
            background: #FCFCFD;
        }

        .roles-page .modal-content {
            border: 0;
            border-radius: 14px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .15);
        }
        .roles-page .modal-header {
            border-bottom: 1px solid #EEF0F6;
            padding: 1rem 1.25rem;
        }
        .roles-page .modal-footer {
            border-top: 1px solid #EEF0F6;
            padding: 1rem 1.25rem;
        }
        .roles-page .modal-body .form-control {
            min-height: 42px;
            border-radius: 10px;
        }
    </style>
@endsection

@section('content')
@php
    $fmt = fn ($v) => number_format((float) $v);
    $filtersActive = request()->filled('q') || request()->filled('app_type') || request()->filled('status');
    $roleKpis = [
        ['icon' => 'fa-shield-alt', 'tone' => 'primary', 'label' => trans('authz.roles_total'), 'value' => $fmt($stats['total'] ?? 0)],
        ['icon' => 'fa-check-circle', 'tone' => 'success', 'label' => trans('authz.roles_active'), 'value' => $fmt($stats['active'] ?? 0)],
        ['icon' => 'fa-lock', 'tone' => 'warning', 'label' => trans('authz.roles_system'), 'value' => $fmt($stats['system'] ?? 0)],
        ['icon' => 'fa-user-cog', 'tone' => 'purple', 'label' => trans('authz.roles_custom'), 'value' => $fmt($stats['custom'] ?? 0)],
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
@endphp

<div class="page-wrapper roles-page">
    <div class="content">
        <div class="page-header">
            <div class="row align-items-center g-3">
                <div class="col">
                    <h3 class="page-title mb-1">
                        @lang('authz.clinic_roles')
                        <span class="role-badge tone-primary ms-1 align-middle">{{ $roles->total() }} @lang('authz.roles_count')</span>
                    </h3>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-primary btn-roles-primary" data-bs-toggle="modal" data-bs-target="#add_clinic_role">
                        <i class="fa fa-plus"></i>
                        <span>@lang('admin.New Role')</span>
                    </button>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="roles-stats mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0"><i class="fa fa-chart-bar me-1"></i>@lang('main.statistics')</h5>
            </div>
            <div class="row g-3">
                @foreach($roleKpis as $kpi)
                    <div class="col-6 col-md-4 col-xl-3">
                        <div class="card roles-kpi adm-tone-{{ $kpi['tone'] }} h-100 mb-0">
                            <div class="card-body">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div>
                                        <p class="roles-kpi-label mb-1">{{ $kpi['label'] }}</p>
                                        <h4 class="roles-kpi-value">{{ $kpi['value'] }}</h4>
                                    </div>
                                    <span class="roles-kpi-icon"><i class="fa {{ $kpi['icon'] }}"></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <form method="GET" class="roles-toolbar mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-lg-4">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa fa-search"></i></span>
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="@lang('authz.search_roles')">
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <select name="app_type" class="form-control">
                        <option value="">@lang('authz.all_types')</option>
                        @foreach(($formAppTypes ?? $appTypes) as $type)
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
                        <button type="submit" class="btn btn-primary btn-roles-filter flex-grow-1">
                            <i class="fa fa-filter"></i>
                            <span>@lang('admin.Filter')</span>
                        </button>
                        @if($filtersActive)
                            <a href="{{ route('clinic.roles.index') }}" class="btn btn-roles-clear" title="@lang('authz.clear_filters')">
                                <i class="fa fa-times"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        <div class="card roles-table-card mb-0">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table roles-table mb-0">
                        <thead>
                        <tr>
                            <th>@lang('admin.Role')</th>
                            <th>@lang('authz.app_type')</th>
                            <th>@lang('authz.permissions_count')</th>
                            <th>@lang('admin.Status')</th>
                            <th class="text-end">@lang('admin.Actions')</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($roles as $role)
                            @php
                                $canonicalAppType = \App\Support\PermissionCatalog::canonicalizeAppType((int) $role->app_type);
                                $type = $appTypes->get($canonicalAppType) ?: $appTypes->get($role->app_type);
                                $tone = $typeTone($canonicalAppType);
                                $isSystem = (bool) $role->is_system;
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="role-icon adm-tone-{{ $isSystem ? 'warning' : $tone }}">
                                            <i class="fa {{ $isSystem ? 'fa-lock' : 'fa-user-shield' }}"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="role-name text-truncate">
                                                {{ $role->display_name }}
                                                @if($isSystem)
                                                    <span class="role-badge tone-warning ms-1">@lang('authz.system_role')</span>
                                                @else
                                                    <span class="role-badge tone-muted ms-1">@lang('authz.clinic_custom')</span>
                                                @endif
                                            </div>
                                            <div class="role-meta text-truncate">{{ $role->name }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($type)
                                        <span class="role-badge tone-{{ $tone }}">
                                            {{ app()->getLocale()=='ar' ? $type->name_ar : $type->name_en }}
                                        </span>
                                    @else
                                        <span class="role-badge tone-warning">@lang('authz.missing_app_type')</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="role-badge tone-info">
                                        <i class="fa fa-key"></i>
                                        {{ number_format((int) ($role->permissions_count ?? 0)) }}
                                    </span>
                                </td>
                                <td>
                                    @if((int) $role->status === 1)
                                        <span class="role-badge tone-success">
                                            <i class="fa fa-circle" style="font-size:7px"></i>
                                            @lang('admin.Active')
                                        </span>
                                    @else
                                        <span class="role-badge tone-muted">
                                            <i class="fa fa-circle" style="font-size:7px"></i>
                                            @lang('admin.Inactive')
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="role-actions justify-content-end">
                                        <a href="{{ route('clinic.roles.show', $role->id) }}"
                                           class="btn btn-action btn-action-perms"
                                           title="@lang('authz.manage_permissions')"
                                           data-bs-toggle="tooltip">
                                            <i class="fa fa-key"></i>
                                        </a>
                                        <button type="button"
                                                class="btn btn-action btn-action-edit"
                                                data-bs-toggle="modal"
                                                data-bs-target="#edit_clinic_role_{{ $role->id }}"
                                                title="@lang('admin.Edit')">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        @if($isSystem)
                                            <button type="button"
                                                    class="btn btn-action btn-action-delete is-disabled"
                                                    disabled
                                                    title="@lang('authz.system_role_readonly')">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        @else
                                            <form action="{{ route('clinic.roles.destroy', $role->id) }}"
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
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="roles-empty">
                                        <div class="roles-empty-icon"><i class="fa fa-shield-alt"></i></div>
                                        <h5>@lang('authz.no_clinic_roles')</h5>
                                        <p>@lang('authz.no_clinic_roles_hint')</p>
                                        @if($filtersActive)
                                            <a href="{{ route('clinic.roles.index') }}" class="btn btn-roles-clear me-2">
                                                <i class="fa fa-times"></i> @lang('authz.clear_filters')
                                            </a>
                                        @endif
                                        <button type="button" class="btn btn-primary btn-roles-primary" data-bs-toggle="modal" data-bs-target="#add_clinic_role">
                                            <i class="fa fa-plus"></i> @lang('admin.New Role')
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if($roles->total() > 0)
                    <div class="roles-footer d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                        <div class="text-muted small">
                            @lang('authz.showing_results', [
                                'from' => $roles->firstItem(),
                                'to' => $roles->lastItem(),
                                'total' => $roles->total(),
                            ])
                        </div>
                        <div>
                            {{ $roles->onEachSide(1)->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@foreach($roles as $role)
<div class="modal fade" id="edit_clinic_role_{{ $role->id }}" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('clinic.roles.update', $role->id) }}">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">@lang('admin.Edit') — {{ $role->display_name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if($role->is_system)
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            @lang('authz.system_role_name_locked')
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label">@lang('admin.Name (Arabic)')</label>
                        <input type="text" name="name_ar" class="form-control" value="{{ $role->name_ar }}">
                    </div>
                    <div class="mb-3">
                        @php $editAppType = \App\Support\PermissionCatalog::canonicalizeAppType((int) $role->app_type); @endphp
                        <label class="form-label">@lang('authz.app_type')</label>
                        <select name="app_type" class="form-control" required @if($role->is_system) disabled @endif>
                            @foreach(($formAppTypes ?? $appTypes) as $type)
                                <option value="{{ $type->id }}" @if((int) $editAppType === (int) $type->id) selected @endif>
                                    {{ app()->getLocale()=='ar' ? $type->name_ar : $type->name_en }}
                                </option>
                            @endforeach
                        </select>
                        @if($role->is_system)
                            <input type="hidden" name="app_type" value="{{ $editAppType }}">
                        @endif
                        <small class="text-muted">@lang('authz.role_app_type_hint')</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">@lang('admin.Status')</label>
                        <select name="status" class="form-control">
                            <option value="1" @if((int)$role->status === 1) selected @endif>@lang('admin.Active')</option>
                            <option value="0" @if((int)$role->status !== 1) selected @endif>@lang('admin.Inactive')</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-roles-clear" data-bs-dismiss="modal">@lang('admin.Close')</button>
                    <button type="submit" class="btn btn-primary btn-roles-primary">@lang('admin.Update')</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

<div class="modal fade" id="add_clinic_role" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('clinic.roles.store') }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">@lang('admin.New Role')</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">@lang('admin.Name')</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">@lang('admin.Name (Arabic)')</label>
                        <input type="text" name="name_ar" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">@lang('authz.app_type')</label>
                        <select name="app_type" class="form-control" required>
                            @foreach(($formAppTypes ?? $appTypes) as $type)
                                <option value="{{ $type->id }}">
                                    {{ app()->getLocale()=='ar' ? $type->name_ar : $type->name_en }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">@lang('authz.role_app_type_hint')</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">@lang('admin.Status')</label>
                        <select name="status" class="form-control">
                            <option value="1">@lang('admin.Active')</option>
                            <option value="0">@lang('admin.Inactive')</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-roles-clear" data-bs-dismiss="modal">@lang('admin.Close')</button>
                    <button type="submit" class="btn btn-primary btn-roles-primary">@lang('admin.Save')</button>
                </div>
            </div>
        </form>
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
