<?php $page = 'platform-admins'; ?>
@extends('layout_new.mainlayout')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="d-flex align-items-sm-center flex-sm-row flex-column gap-2 pb-3 mb-3 border-bottom">
            <div class="flex-grow-1">
                <h4 class="fw-bold mb-0">
                    @lang('authz.platform_admins')
                    <span class="badge badge-soft-primary fw-medium border py-1 px-2 border-primary fs-13 ms-1">
                        {{ $users->total() }}
                    </span>
                </h4>
            </div>
            <div class="text-end">
                <a href="{{ route('users.create') }}" class="btn btn-primary fs-13 btn-md">
                    <i class="ti ti-plus me-1"></i>@lang('authz.add_admin')
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="@lang('admin.search')">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-control">
                    <option value="">@lang('admin.Status')</option>
                    <option value="1" @if(request('status') === '1') selected @endif>@lang('admin.Active')</option>
                    <option value="0" @if(request('status') === '0') selected @endif>@lang('admin.Inactive')</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-secondary w-100">@lang('admin.Filter')</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-nowrap">
                <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>@lang('admin.Name')</th>
                    <th>Email</th>
                    <th>@lang('admin.phone')</th>
                    <th>@lang('admin.Role')</th>
                    <th>@lang('admin.Status')</th>
                    <th>@lang('admin.Actions')</th>
                </tr>
                </thead>
                <tbody>
                @forelse($users as $admin)
                    @php $isEnvSuperAdmin = $admin->isEnvSuperAdmin(); @endphp
                    <tr>
                        <td>{{ $admin->id }}</td>
                        <td>{{ $admin->name }}</td>
                        <td>
                            {{ $admin->email }}
                            @if($isEnvSuperAdmin)
                                <span class="badge badge-soft-warning border border-warning px-2 py-1 fs-12 ms-1"
                                      title="@lang('authz.env_super_admin_hint')">
                                    <i class="ti ti-crown me-1"></i>@lang('authz.env_super_admin')
                                </span>
                            @endif
                        </td>
                        <td>{{ $admin->phone ?: '—' }}</td>
                        <td>
                            @if($isEnvSuperAdmin)
                                <span class="text-muted">@lang('authz.env_super_admin_bypass')</span>
                            @else
                                @php
                                    $roleLabels = $admin->roles->map(function ($role) {
                                        return $role->display_name;
                                    })->filter()->values();
                                @endphp
                                {{ $roleLabels->implode(', ') ?: '—' }}
                            @endif
                        </td>
                        <td>
                            @if((int) $admin->status === 1)
                                <span class="badge badge-soft-success border border-success px-2 py-1 fs-13">@lang('admin.Active')</span>
                            @else
                                <span class="badge badge-soft-danger border border-danger px-2 py-1 fs-13">@lang('admin.Inactive')</span>
                            @endif
                        </td>
                        <td class="d-flex gap-2">
                            <a href="{{ route('edit-user', $admin->id) }}" class="btn btn-sm btn-warning text-white">@lang('admin.Edit')</a>
                            @if((int) auth()->id() !== (int) $admin->id)
                                <form action="{{ route('destroy-user', $admin->id) }}" method="POST" onsubmit="return confirm('@lang('admin.Are you sure?')')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger text-white">@lang('admin.Delete')</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">@lang('authz.no_admins')</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    </div>
</div>
@endsection
