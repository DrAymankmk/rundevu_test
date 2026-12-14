@php
    $rolesByAppType = $rolesByAppType ?? [];
    $defaultRoles = $defaultRoles ?? [];
    $selectedAppType = (string) old('app_type', optional($staff)->app_type ?? (optional($appTypes->first())->id ?? ''));
    $currentRole = old('role');
    if ($currentRole === null && $staff && $staff->relationLoaded('roles')) {
        $currentRole = optional($staff->roles->first())->name;
    } elseif ($currentRole === null && $staff) {
        $currentRole = optional($staff->roles()->first())->name;
    }
@endphp

<div class="row" id="staff-role-form"
     data-roles='@json($rolesByAppType)'
     data-defaults='@json($defaultRoles)'
     data-selected-role="{{ $currentRole }}">
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.Name')</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', optional($staff)->name) }}" required>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="{{ old('email', optional($staff)->email) }}" required>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.phone')</label>
        <input type="text" name="phone" class="form-control" value="{{ old('phone', optional($staff)->phone) }}">
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('authz.app_type')</label>
        <select name="app_type" id="staff_app_type" class="form-control" required>
            @foreach($appTypes as $type)
                <option value="{{ $type->id }}" @if($selectedAppType === (string) $type->id) selected @endif>
                    {{ app()->getLocale()=='ar' ? $type->name_ar : $type->name_en }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.Role')</label>
        <select name="role" id="staff_role" class="form-control">
            <option value="">@lang('authz.default_by_app_type')</option>
        </select>
        <small class="text-muted d-block mt-1">@lang('authz.role_filtered_by_app_type')</small>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.Status')</label>
        <select name="status" class="form-control">
            <option value="1" @if((string)old('status', optional($staff)->status ?? 1) === '1') selected @endif>@lang('admin.Active')</option>
            <option value="0" @if((string)old('status', optional($staff)->status) === '0') selected @endif>@lang('admin.Inactive')</option>
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.password')</label>
        <input type="password" name="password" class="form-control" @if(!$staff) required @endif>
        @if($staff)
            <small class="text-muted">@lang('authz.password_optional')</small>
        @endif
    </div>
</div>

@once
@push('scripts')
<script>
(function () {
    function initStaffRoleForm() {
        var root = document.getElementById('staff-role-form');
        if (!root) return;

        var appTypeSelect = document.getElementById('staff_app_type');
        var roleSelect = document.getElementById('staff_role');
        if (!appTypeSelect || !roleSelect) return;

        var rolesByAppType = {};
        var defaults = {};
        try { rolesByAppType = JSON.parse(root.getAttribute('data-roles') || '{}'); } catch (e) {}
        try { defaults = JSON.parse(root.getAttribute('data-defaults') || '{}'); } catch (e) {}
        var preferred = root.getAttribute('data-selected-role') || '';

        function fillRoles(keepPreferred) {
            var appType = String(appTypeSelect.value || '');
            var options = rolesByAppType[appType] || rolesByAppType[parseInt(appType, 10)] || [];
            var defaultName = defaults[appType] || defaults[parseInt(appType, 10)] || '';
            var previous = keepPreferred ? preferred : roleSelect.value;

            roleSelect.innerHTML = '';
            var blank = document.createElement('option');
            blank.value = '';
            blank.textContent = @json(__('authz.default_by_app_type')) + (defaultName ? ' (' + defaultName + ')' : '');
            roleSelect.appendChild(blank);

            options.forEach(function (role) {
                var opt = document.createElement('option');
                opt.value = role.name;
                opt.textContent = role.label + (role.is_system ? ' [' + @json(__('authz.system_role')) + ']' : '');
                if (previous && previous === role.name) {
                    opt.selected = true;
                }
                roleSelect.appendChild(opt);
            });

            if (previous && !Array.prototype.some.call(roleSelect.options, function (o) { return o.value === previous; })) {
                roleSelect.value = '';
            }
        }

        appTypeSelect.addEventListener('change', function () {
            preferred = '';
            fillRoles(false);
        });

        fillRoles(true);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initStaffRoleForm);
    } else {
        initStaffRoleForm();
    }
})();
</script>
@endpush
@endonce
