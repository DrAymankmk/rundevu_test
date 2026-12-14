<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        if (! config('authz.enforce_active_account', true)) {
            return $next($request);
        }

        $user = $request->user();
        if ($user && isset($user->status) && (int) $user->status === 0) {
            auth()->logout();
            return redirect()->route('admin.login')
                ->withErrors(['email' => __('auth.account_suspended') ?: 'Account suspended.']);
        }

        return $next($request);
    }
}
