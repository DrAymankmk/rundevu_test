<?php $page = 'permissions'; ?>
@extends('layout_new.mainlayout')
@section('content')

<style>
    .perm-page .perm-toolbar {
        position: sticky;
        top: 0;
        z-index: 20;
        background: #fff;
        border-bottom: 1px solid #e9ecef;
        padding: 12px 0;
        margin-bottom: 16px;
    }

    .perm-page .perm-group {
        border: 1px solid #e9ecef;
        border-radius: 10px;
        margin-bottom: 14px;
        overflow: hidden;
        background: #fff;
    }

    .perm-page .perm-group-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 16px;
        background: #f8fafc;
        border-bottom: 1px solid #e9ecef;
        cursor: pointer;
        user-select: none;
    }

    .perm-page .perm-group-header h6 {
        margin: 0;
        font-weight: 700;
    }

    .perm-page .perm-group-body {
        padding: 14px 16px;
    }

    .perm-page .perm-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 10px 12px;
        border: 1px solid #eef2f7;
        border-radius: 8px;
        height: 100%;
        background: #fff;
        transition: border-color .15s, background .15s;
    }

    .perm-page .perm-item:hover {
        border-color: #cfe2ff;
        background: #f8fbff;
    }

    .perm-page .perm-item.is-checked {
        border-color: #86b7fe;
        background: #f0f7ff;
    }

    .perm-page .perm-item .form-check-input {
        margin-top: 3px;
        margin-right: 0;
        margin-left: 0;
        flex-shrink: 0;
    }

    .perm-page .perm-item label {
        margin: 0;
        padding-left: 4px;
        cursor: pointer;
        flex: 1;
        line-height: 1.35;
    }

    .perm-page .perm-item .perm-key {
        display: block;
        font-size: 12px;
        color: #6c757d;
        margin-top: 2px;
        word-break: break-all;
    }

    .perm-page .perm-check {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }

    .perm-page .perm-check .form-check-input {
        margin: 0;
        float: none;
    }

    .perm-page .perm-check .form-check-label {
        margin: 0;
        padding: 0;
        line-height: 1.2;
    }

    .perm-page .perm-empty {
        display: none;
        text-align: center;
        color: #6c757d;
        padding: 40px 12px;
    }

    .perm-page .perm-save-bar {
        position: sticky;
        bottom: 12px;
        z-index: 20;
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        padding: 12px;
        background: rgba(255, 255, 255, .95);
        border: 1px solid #e9ecef;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .08);
    }

    .perm-page .perm-count {
        font-size: 13px;
        color: #64748b;
    }

    .perm-page .perm-group.is-collapsed .perm-group-body {
        display: none;
    }

    .perm-page .perm-group.is-hidden {
        display: none;
    }

    [dir="rtl"] .perm-page .perm-item label {
        padding-left: 0;
        padding-right: 4px;
    }
</style>

<div class="page-wrapper perm-page">
    <div class="content">

        <h6 class="fs-14 mb-2">
            <a href="{{ route('roles.index') }}">
                <i class="ti ti-chevron-left me-1"></i>@lang('authz.platform_roles')
            </a>
        </h6>

        <div class="d-flex align-items-sm-center flex-sm-row flex-column gap-2 mb-2">
            <div class="flex-grow-1">
                <h4 class="fw-bold mb-1">@lang('admin.Permissions')</h4>
                <div class="text-muted">
                    {{ $role->display_name }}
                    <span class="badge badge-soft-secondary border ms-1">{{ $role->name }}</span>
                    @if($role->is_system)
                        <span class="badge badge-soft-secondary ms-1">@lang('authz.system_role')</span>
                    @endif
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form id="permissions-form" action="{{ route('roles.permissions.update', $role->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="perm-toolbar">
                <div class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti ti-search"></i></span>
                            <input type="search" id="perm-search" class="form-control"
                                   placeholder="@lang('authz.search_permissions')" autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-7 d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                        <div class="perm-check">
                            <input class="form-check-input" type="checkbox" id="select-all-page">
                            <label class="form-check-label" for="select-all-page">@lang('authz.select_all_permissions')</label>
                        </div>
                        <button type="button" class="btn btn-light btn-sm" id="expand-all">@lang('authz.expand_all')</button>
                        <button type="button" class="btn btn-light btn-sm" id="collapse-all">@lang('authz.collapse_all')</button>
                        <span class="perm-count" id="perm-selected-count">0 @lang('authz.selected')</span>
                    </div>
                </div>
            </div>

            <div id="perm-groups">
                @forelse($permissions as $group)
                    @php
                        $children = $group->child;
                        $childIds = $children->pluck('id')->all();
                        $checkedCount = count(array_intersect($childIds, $assignedIds));
                        $allChecked = count($childIds) > 0 && $checkedCount === count($childIds);
                    @endphp
                    <div class="perm-group"
                         data-group-id="{{ $group->id }}"
                         data-search="{{ strtolower($group->display_name.' '.$group->name.' '.$children->pluck('name')->implode(' ').' '.$children->pluck('name_en')->implode(' ').' '.$children->pluck('name_ar')->implode(' ')) }}">
                        <div class="perm-group-header" data-toggle-group>
                            <div class="d-flex align-items-center gap-2">
                                <i class="ti ti-chevron-down group-chevron"></i>
                                <h6>{{ $group->display_name }}</h6>
                                <span class="badge bg-light text-dark border group-count">{{ $checkedCount }}/{{ count($childIds) }}</span>
                            </div>
                            <div class="perm-check" onclick="event.stopPropagation()">
                                <input id="select-all-{{ $group->id }}"
                                       class="form-check-input select-group"
                                       type="checkbox"
                                       data-group="{{ $group->id }}"
                                       {{ $allChecked ? 'checked' : '' }}>
                                <label class="form-check-label" for="select-all-{{ $group->id }}">@lang('admin.Allow All')</label>
                            </div>
                        </div>
                        <div class="perm-group-body">
                            <div class="row g-2">
                                @forelse($children as $child)
                                    @php $isChecked = in_array($child->id, $assignedIds, true); @endphp
                                    <div class="col-12 col-md-6 col-xl-4 perm-col"
                                         data-search="{{ strtolower($child->display_name.' '.$child->name.' '.($child->name_en ?? '').' '.($child->name_ar ?? '')) }}">
                                        <div class="perm-item {{ $isChecked ? 'is-checked' : '' }}">
                                            <input class="form-check-input child-permission"
                                                   type="checkbox"
                                                   id="perm-{{ $child->id }}"
                                                   name="permissions[]"
                                                   value="{{ $child->id }}"
                                                   data-group="{{ $group->id }}"
                                                   data-perm-name="{{ $child->name }}"
                                                   {{ $isChecked ? 'checked' : '' }}>
                                            <label for="perm-{{ $child->id }}">
                                                <span>{{ $child->display_name }}</span>
                                                <span class="perm-key">{{ $child->name }}</span>
                                            </label>
                                            @include('includes_admin.permission_help', ['name' => $child->name])
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-muted">—</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="alert alert-light border">@lang('authz.no_permissions')</div>
                @endforelse
            </div>

            <div class="perm-empty" id="perm-empty">@lang('authz.no_permission_matches')</div>

            <div class="perm-save-bar mt-3">
                <a href="{{ route('roles.index') }}" class="btn btn-light">@lang('admin.Close')</a>
                @can('roles.manage')
                <button type="submit" class="btn btn-primary px-4">@lang('admin.Save')</button>
                @endcan
            </div>
        </form>
    </div>

    @component('components.footer')@endcomponent
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('permissions-form');
    const searchInput = document.getElementById('perm-search');
    const selectAllPage = document.getElementById('select-all-page');
    const selectedCount = document.getElementById('perm-selected-count');
    const emptyState = document.getElementById('perm-empty');
    const groups = Array.from(document.querySelectorAll('.perm-group'));
    const selectedLabel = @json(__('authz.selected'));

    function updateSelectedCount() {
        const count = form.querySelectorAll('.child-permission:checked').length;
        selectedCount.textContent = count + ' ' + selectedLabel;
    }

    function syncGroup(groupId) {
        const boxes = form.querySelectorAll('.child-permission[data-group="' + groupId + '"]');
        const checked = form.querySelectorAll('.child-permission[data-group="' + groupId + '"]:checked');
        const groupCb = form.querySelector('.select-group[data-group="' + groupId + '"]');
        const badge = document.querySelector('.perm-group[data-group-id="' + groupId + '"] .group-count');

        if (groupCb) {
            groupCb.checked = boxes.length > 0 && boxes.length === checked.length;
            groupCb.indeterminate = checked.length > 0 && checked.length < boxes.length;
        }
        if (badge) {
            badge.textContent = checked.length + '/' + boxes.length;
        }
    }

    function syncPageSelectAll() {
        const boxes = form.querySelectorAll('.child-permission');
        const checked = form.querySelectorAll('.child-permission:checked');
        selectAllPage.checked = boxes.length > 0 && boxes.length === checked.length;
        selectAllPage.indeterminate = checked.length > 0 && checked.length < boxes.length;
        updateSelectedCount();
    }

    function markItem(cb) {
        const item = cb.closest('.perm-item');
        if (item) {
            item.classList.toggle('is-checked', cb.checked);
        }
    }

    function applyViewCascade(cb) {
        const name = cb.dataset.permName || '';
        const groupId = cb.dataset.group;
        if (!name || !groupId) return;

        const boxes = Array.from(form.querySelectorAll('.child-permission[data-group="' + groupId + '"]'));
        if (name.endsWith('.view') && !cb.checked) {
            boxes.forEach(function (other) {
                if (other === cb) return;
                other.checked = false;
                markItem(other);
            });
            return;
        }

        if (!name.endsWith('.view') && cb.checked) {
            boxes.forEach(function (other) {
                const otherName = other.dataset.permName || '';
                if (otherName.endsWith('.view') && !other.checked) {
                    other.checked = true;
                    markItem(other);
                }
            });
        }
    }

    form.querySelectorAll('.child-permission').forEach(function (cb) {
        markItem(cb);
        cb.addEventListener('change', function () {
            applyViewCascade(cb);
            markItem(cb);
            syncGroup(cb.dataset.group);
            syncPageSelectAll();
        });
    });

    form.querySelectorAll('.select-group').forEach(function (groupCb) {
        groupCb.addEventListener('change', function () {
            form.querySelectorAll('.child-permission[data-group="' + groupCb.dataset.group + '"]').forEach(function (cb) {
                cb.checked = groupCb.checked;
                markItem(cb);
            });
            syncGroup(groupCb.dataset.group);
            syncPageSelectAll();
        });
    });

    selectAllPage.addEventListener('change', function () {
        form.querySelectorAll('.child-permission').forEach(function (cb) {
            cb.checked = selectAllPage.checked;
            markItem(cb);
        });
        groups.forEach(function (group) {
            syncGroup(group.dataset.groupId);
        });
        syncPageSelectAll();
    });

    document.querySelectorAll('[data-toggle-group]').forEach(function (header) {
        header.addEventListener('click', function () {
            header.closest('.perm-group').classList.toggle('is-collapsed');
        });
    });

    document.getElementById('expand-all').addEventListener('click', function () {
        groups.forEach(function (group) {
            group.classList.remove('is-collapsed');
        });
    });

    document.getElementById('collapse-all').addEventListener('click', function () {
        groups.forEach(function (group) {
            group.classList.add('is-collapsed');
        });
    });

    searchInput.addEventListener('input', function () {
        const q = searchInput.value.trim().toLowerCase();
        let visibleGroups = 0;

        groups.forEach(function (group) {
            let visibleItems = 0;
            group.querySelectorAll('.perm-col').forEach(function (col) {
                const match = !q || (col.dataset.search || '').includes(q) || (group.dataset.search || '').includes(q);
                col.style.display = match ? '' : 'none';
                if (match) visibleItems++;
            });

            const groupMatch = !q || (group.dataset.search || '').includes(q) || visibleItems > 0;
            group.classList.toggle('is-hidden', !groupMatch || (q && visibleItems === 0 && !(group.dataset.search || '').includes(q)));
            if (!group.classList.contains('is-hidden')) {
                visibleGroups++;
                if (q) group.classList.remove('is-collapsed');
            }
        });

        emptyState.style.display = visibleGroups === 0 ? 'block' : 'none';
    });

    groups.forEach(function (group) {
        syncGroup(group.dataset.groupId);
    });
    syncPageSelectAll();
});
</script>

@endsection
