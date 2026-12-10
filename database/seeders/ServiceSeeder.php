<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Service categories, single services and Basic/Standard/Premium packages (delegates to ServiceCatalogSeeder). */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ServiceCatalogSeeder::class);
    }
}
