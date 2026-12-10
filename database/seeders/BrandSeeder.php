<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            ['Yamaha', 'Japan', 'Japanese engineering known for the R-series sportbikes and refined, reliable commuters.'],
            ['Honda', 'Japan', 'The world\'s largest motorcycle maker, loved in Bangladesh for dependable everyday bikes and scooters.'],
            ['Suzuki', 'Japan', 'Sporty Gixxer street bikes and the versatile V-Strom adventure line-up.'],
            ['Bajaj', 'India', 'Pulsar, Dominar and Discover: performance and value for Indian-subcontinent roads.'],
            ['TVS', 'India', 'Race-bred Apache range and the iQube electric scooter from Chennai.'],
            ['Hero', 'India', 'The world\'s biggest two-wheeler volume brand, famous for fuel-efficient commuters.'],
            ['KTM', 'Austria', 'Ready-to-race Austrian machines: Duke naked bikes and RC sportbikes.'],
            ['Royal Enfield', 'India', 'Classic British-heritage thump with modern reliability, from Classic 350 to Himalayan.'],
            ['Kawasaki', 'Japan', 'Ninja sportbikes and Z naked bikes with unmistakable Kawasaki green.'],
            ['Ducati', 'Italy', 'Italian superbikes with desmodromic V-twin heart and racing pedigree.'],
        ];
        foreach ($brands as $i => [$name, $country, $desc]) {
            $slug = Str::slug($name);
            Brand::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'logo' => "images/brands/{$slug}.svg", 'country' => $country, 'description' => $desc, 'is_active' => true,
            ]);
        }
    }
}
