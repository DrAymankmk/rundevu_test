<?php

namespace App\Providers;

use App\Models\Clinic;
use App\Support\Authz;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Env-listed emails bypass all permission / role checks.
        Gate::before(function ($user, $ability) {
            if ($user instanceof Clinic && Authz::isEnvSuperAdmin($user)) {
                return true;
            }

            return null;
        });
    }
}

