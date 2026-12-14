<?php

namespace App\Services\Auth;

use App\Models\Clinic;
use App\Support\AppType;
use Illuminate\Support\Facades\Auth;

class ClinicContext
{
    public function user(): ?Clinic
    {
        $user = Auth::user();

        return $user instanceof Clinic ? $user : null;
    }

    public function appType(): ?int
    {
        $user = $this->user();

        return $user ? (int) $user->app_type : null;
    }

    /**
     * Owning organization id for tenancy scoping.
     * Branch/clinic org accounts use their own id; platform admin is global (null).
     */
    public function orgId(): ?int
    {
        $user = $this->user();
        if (! $user) {
            return null;
        }

        $appType = (int) $user->app_type;

        if ($appType === AppType::PLATFORM_ADMIN) {
            return null;
        }

        if ($appType === AppType::BRANCH || $appType === AppType::CLINIC) {
            return (int) $user->id;
        }

        return $user->parent_id ? (int) $user->parent_id : (int) $user->id;
    }

    public function branchId(): ?int
    {
        $user = $this->user();
        if (! $user) {
            return null;
        }

        return (int) $user->app_type === AppType::BRANCH ? (int) $user->id : null;
    }

    public function can(string $permission): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return $user->can($permission);
    }

    public function authorizeDashboard(array $appTypes): void
    {
        $current = $this->appType();
        if ($current === null || ! in_array($current, array_map('intval', $appTypes), true)) {
            abort(403, 'Dashboard access denied for this account type.');
        }
    }

    public function isPlatformAdmin(): bool
    {
        return $this->appType() === AppType::PLATFORM_ADMIN;
    }
}
