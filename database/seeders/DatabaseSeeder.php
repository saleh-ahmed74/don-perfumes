<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $this->call([
            DemoStoreConfigurationSeeder::class,
            DemoCatalogSeeder::class,
            DemoOrdersSeeder::class,
        ]);
    }
}
