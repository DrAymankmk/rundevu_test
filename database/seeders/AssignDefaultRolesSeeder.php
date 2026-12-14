<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Delegates to a focused assign-only bootstrap pass.
 * Prefer: php artisan authz:bootstrap
 */
class AssignDefaultRolesSeeder extends Seeder
{
    public function run()
    {
        // Re-seed roles/permissions if missing, then assign the trio by app_type.
        Artisan::call('authz:bootstrap', [
            '--no-fresh' => true,
        ]);

        if ($this->command) {
            $this->command->getOutput()->write(Artisan::output());
        }
    }
}
