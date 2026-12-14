<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Database\Seeders\CmsSeeder;
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // \App\Models\User::factory(10)->create();
        $this->call([
            CountriesSeeder::class,
            LocationsSqlSeeder::class,
            CmsSeeder::class,
            CmsListingPagesSeeder::class,
            NotificationEventsSeeder::class,
            BlogSeeder::class,
            RolesAndPermissionsSeeder::class,
            // AssignDefaultRolesSeeder::class, // run via: php artisan authz:bootstrap --assign
        ]);
    }
}
