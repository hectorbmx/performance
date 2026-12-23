<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndAdminSeeder::class,
            TenantBaseCatalogSeeder::class,
            UnitSeeder::class,
            WorkoutExerciseCatalogSeeder::class,
            WorkoutUpperBodyCatalogSeeder::class,
        ]);
    }
}
