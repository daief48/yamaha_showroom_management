<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

/** Idempotent service catalog (services + packages). Production-safe. Wired into DatabaseSeeder. */
class ServiceCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $cats = [];
        foreach ([['Maintenance', 'wrench'], ['Repair', 'settings-2'], ['Detailing', 'sparkles'], ['Upgrades', 'zap']] as $i => [$name, $icon]) {
            $cats[$name] = ServiceCategory::updateOrCreate(['slug' => \Illuminate\Support\Str::slug($name)], ['name' => $name, 'icon' => $icon, 'sort' => $i, 'is_active' => true]);
        }

        $rows = [
            ['Oil Change', 'Maintenance', 800, 30, false, 'Premium synthetic engine oil replacement with a new oil filter and drain-plug seal.', ['Synthetic oil', 'Oil filter', 'Drain plug seal']],
            ['Engine Service', 'Maintenance', 2200, 150, false, 'Complete engine tune-up: valve clearance check, spark plug, carburettor/throttle body cleaning and compression test.', ['Valve clearance check', 'Spark plug replacement', 'Throttle body clean', 'Compression test']],
            ['Brake Service', 'Repair', 1800, 90, false, 'Pad inspection or replacement, caliper clean, brake fluid bleed and lever free-play adjustment.', ['Brake pad check', 'Fluid bleed', 'Caliper clean']],
            ['Brake Overhaul', 'Repair', 3200, 150, false, 'Full brake rebuild: new pads, disc inspection and resurfacing advice, caliper seal kit and fluid change.', ['New brake pads', 'Disc inspection', 'Caliper seal kit', 'Fluid change']],
            ['Chain & Sprocket Kit', 'Repair', 3500, 120, false, 'Genuine chain and sprocket set fitted and aligned, with a road test.', ['Chain & sprockets', 'Alignment', 'Test ride']],
            ['Full Wash', 'Detailing', 600, 45, false, 'Foam wash, degrease, chain clean and lube, tyre shine and hand dry.', ['Foam wash', 'Chain clean & lube', 'Tyre shine']],
            ['Premium Detailing', 'Detailing', 3500, 240, false, 'Deep wash, machine polish and ceramic wax finish for a showroom shine.', ['Foam wash', 'Machine polish', 'Ceramic wax', 'Plastic restore']],
            ['Basic Package', 'Maintenance', 1800, 90, true, 'Essential care for regular riders: oil change, filter clean and a safety check.', ['Engine oil change', 'Air filter clean', 'Chain lube & adjust', 'Brake check', 'Free wash']],
            ['Standard Package', 'Maintenance', 4200, 180, true, 'Comprehensive service with parts inspection, tune-up and electrical check.', ['Engine oil change', 'Air filter clean', 'Chain lube & adjust', 'Brake check', 'Free wash', 'Spark plug', 'Throttle & carb tune', 'Electrical check']],
            ['Premium Package', 'Maintenance', 8500, 360, true, 'The full works: every system inspected, serviced and road-tested.', ['Engine oil change', 'Air filter clean', 'Chain lube & adjust', 'Brake check', 'Free wash', 'Spark plug', 'Throttle & carb tune', 'Electrical check', 'Suspension service', 'Ceramic wax']],
        ];

        foreach ($rows as [$name, $cat, $price, $mins, $pkg, $desc, $inc]) {
            Service::updateOrCreate(['name' => $name], [
                'service_category_id' => $cats[$cat]->id, 'category' => $cat, 'description' => $desc, 'base_price' => $price,
                'duration_minutes' => $mins, 'is_package' => $pkg, 'includes' => $inc, 'is_active' => true,
            ]);
        }
    }
}
