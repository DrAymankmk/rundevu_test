<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Restore role permissions</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               font-family: system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif; background: #f3f5f8; color: #1f2937; }
        .card { width: 100%; max-width: 440px; background: #fff; border-radius: 12px; padding: 28px;
                box-shadow: 0 6px 24px rgba(15, 23, 42, .08); }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .step { color: #6b7280; font-size: 13px; margin: 0 0 20px; }
        label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; }
        input, select { width: 100%; padding: 10px 12px; font-size: 15px; border: 1px solid #d1d5db; border-radius: 8px; }
        input:focus, select:focus { outline: 2px solid #2563eb; outline-offset: 1px; border-color: #2563eb; }
        button { margin-top: 16px; width: 100%; padding: 11px; font-size: 15px; font-weight: 600; color: #fff;
                 background: #2563eb; border: 0; border-radius: 8px; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .error { color: #b91c1c; font-size: 13px; margin-top: 6px; }
        .success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 10px 12px; border-radius: 8px; font-size: 14px; margin-bottom: 16px; }
        .info { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px 12px; font-size: 14px; margin-bottom: 16px; }
        .perms { font-size: 12px; color: #6b7280; margin-top: 10px; }
        .links { display: flex; justify-content: space-between; margin-top: 18px; font-size: 13px; }
        .links a, .links button { color: #2563eb; background: none; border: 0; padding: 0; margin: 0; width: auto; font-size: 13px; font-weight: 400; cursor: pointer; text-decoration: none; }
    </style>
</head>
<body>
<div class="card">
    <h1>Restore role permissions</h1>

    @if (session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif

    @if ($step === 'password')
        <p class="step">Step 1 of 3: enter the recovery password</p>
        <form method="POST" action="{{ route('authz-recovery.unlock') }}">
            @csrf
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required autofocus>
            @error('password') <div class="error">{{ $message }}</div> @enderror
            <button type="submit">Continue</button>
        </form>

    @elseif ($step === 'clinic')
        <p class="step">Step 2 of 3: which clinic?</p>
        <form method="GET" action="{{ route('authz-recovery') }}">
            <label for="clinic_id">Clinic ID</label>
            <input type="number" id="clinic_id" name="clinic_id" min="1" value="{{ request('clinic_id') }}" required autofocus>
            @error('clinic_id') <div class="error">{{ $message }}</div> @enderror
            <button type="submit">Find roles</button>
        </form>

    @else
        <p class="step">Step 3 of 3: choose the role to restore</p>
        <div class="info">
            Clinic <strong>#{{ $clinic->id }}</strong> {{ $clinic->name ?? '' }}
        </div>

        @if ($roles->isEmpty())
            <div class="error">This clinic has no roles.</div>
        @else
            <form method="POST" action="{{ route('authz-recovery.grant') }}">
                @csrf
                <input type="hidden" name="clinic_id" value="{{ $clinicId }}">
                <label for="role_id">Role</label>
                <select id="role_id" name="role_id" required>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" {{ str_contains($role->name, 'clinic_admin') ? 'selected' : '' }}>
                            {{ $role->name }}{{ $role->name_ar ? ' — '.$role->name_ar : '' }}
                        </option>
                    @endforeach
                </select>
                @error('role_id') <div class="error">{{ $message }}</div> @enderror
                <div class="perms">Gives back: {{ implode(', ', \App\Http\Controllers\AuthzRecoveryController::PERMISSIONS) }}</div>
                <button type="submit">Restore permissions</button>
            </form>
        @endif
    @endif

    @if ($step !== 'password')
        <div class="links">
            <a href="{{ route('authz-recovery') }}">Another clinic</a>
            <form method="POST" action="{{ route('authz-recovery.lock') }}">
                @csrf
                <button type="submit">Lock</button>
            </form>
        </div>
    @endif
</div>
</body>
</html>
