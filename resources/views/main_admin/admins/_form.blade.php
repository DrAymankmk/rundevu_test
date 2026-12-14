@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.Name')</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', optional($user)->name) }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.email')</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', optional($user)->email) }}" required>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.phone')</label>
        <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', optional($user)->phone) }}">
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.Role')</label>
        <select name="role" class="form-control @error('role') is-invalid @enderror" required>
            @foreach($roles as $role)
                <option value="{{ $role->name }}"
                    @if(old('role', optional($user)->roles?->first()?->name) === $role->name) selected
                    @elseif(! old('role') && ! optional($user)->roles?->count() && $role->name === 'super_admin') selected
                    @endif>
                    {{ $role->display_name }}
                    @if($role->is_system) ({{ __('authz.system_role') }}) @endif
                </option>
            @endforeach
        </select>
        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.Status')</label>
        <select name="status" class="form-control @error('status') is-invalid @enderror">
            <option value="1" @if((string) old('status', optional($user)->status ?? 1) === '1') selected @endif>@lang('admin.Active')</option>
            <option value="0" @if((string) old('status', optional($user)->status) === '0') selected @endif>@lang('admin.Inactive')</option>
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">@lang('admin.password')</label>
        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" @if(!$user) required @endif>
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if($user)
            <small class="text-muted">@lang('authz.password_optional')</small>
        @endif
    </div>
</div>
