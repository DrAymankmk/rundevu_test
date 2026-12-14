<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Delegates to `authz:bootstrap --no-assign` so DatabaseSeeder stays compatible.
 * Prefer: php artisan authz:bootstrap
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        Artisan::call('authz:bootstrap', [
            '--no-assign' => true,
        ]);

        if ($this->command) {
            $this->command->getOutput()->write(Artisan::output());
        }
    }
}
