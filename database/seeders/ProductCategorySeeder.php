<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductCategorySeeder extends Seeder
{
    public const TREE = [
        'Engine Parts' => ['cog', ['Spark Plugs', 'Air & Oil Filters', 'Clutch & Chain Kits']],
        'Brakes' => ['disc', ['Brake Pads', 'Brake Discs', 'Brake Fluid & Levers']],
        'Tyres & Wheels' => ['circle-dot', ['Tyres', 'Tubes & Rims']],
        'Electricals' => ['plug-zap', ['Batteries', 'Lighting', 'Switches & Horns']],
        'Helmets & Riding Gear' => ['hard-hat', ['Helmets', 'Gloves', 'Jackets']],
        'Lubricants' => ['droplets', ['Engine Oil', 'Chain Lube & Cleaners']],
        'Accessories' => ['package', ['Mirrors & Guards', 'Covers & Mounts', 'Luggage']],
    ];

    public function run(): void
    {
        $i = 0;
        foreach (self::TREE as $parent => [$icon, $children]) {
            $p = ProductCategory::updateOrCreate(['slug' => Str::slug($parent)], [
                'parent_id' => null, 'name' => $parent, 'icon' => $icon, 'sort' => $i++, 'is_active' => true,
                'description' => "Genuine and aftermarket {$parent} for all popular models.",
            ]);
            foreach ($children as $j => $child) {
                ProductCategory::updateOrCreate(['slug' => Str::slug($child)], [
                    'parent_id' => $p->id, 'name' => $child, 'sort' => $j, 'is_active' => true,
                ]);
            }
        }
    }
}
