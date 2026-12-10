<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Production-safe: roles, catalog, settings and content. All idempotent (re-runnable).
        $this->call([
            RolePermissionSeeder::class,
            SettingSeeder::class,
            BrandSeeder::class,
            BikeCategorySeeder::class,
            BikeSeeder::class,
            ProductCategorySeeder::class,
            ProductSeeder::class,
            ServiceSeeder::class,
            MechanicSeeder::class,
            CouponSeeder::class,
            BannerSeeder::class,
            PageSeeder::class,
            FaqSeeder::class,
        ]);

        // Demo-only data (accounts with the well-known password, customers and six months of activity).
        if (! app()->environment('production')) {
            $this->call([
                AdminUserSeeder::class,
                CustomerSeeder::class,
                DemoActivitySeeder::class,
            ]);
        }
    }
}
