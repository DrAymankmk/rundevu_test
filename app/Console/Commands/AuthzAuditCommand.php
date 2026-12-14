<?php

namespace App\Console\Commands;

use App\Models\Clinic;
use Illuminate\Console\Command;

class AuthzAuditCommand extends Command
{
    protected $signature = 'authz:audit';

    protected $description = 'Report clinics without Spatie roles and roles without permissions';

    public function handle()
    {
        $withoutRoles = Clinic::query()
            ->whereDoesntHave('roles')
            ->count();

        $this->line('Clinics without roles: ' . $withoutRoles);

        $roles = \App\Models\Role::withCount('permissions')->get(['id', 'name', 'name_ar']);
        $this->table(['id', 'name', 'name_ar', 'permissions_count'], $roles->map(function ($role) {
            return [
                $role->id,
                $role->name,
                $role->name_ar,
                $role->permissions_count,
            ];
        })->toArray());

        return 0;
    }
}
