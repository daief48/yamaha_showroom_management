<?php

namespace Database\Seeders;

use App\Models\BikeCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BikeCategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Sports', 'zap', 'images/bikes/ducati-supersport-red.jpg', 'Fully-faired performance machines built for speed and cornering.'],
            ['Commuter', 'route', 'images/bikes/classic-retro-black.jpg', 'Efficient, comfortable everyday bikes for city traffic.'],
            ['Cruiser', 'compass', 'images/bikes/cruiser-blackout.jpg', 'Relaxed riding position, torquey engines and road presence.'],
            ['Adventure', 'mountain', 'images/hero/hero-desert-cruiser.jpg', 'Long-travel suspension and touring comfort for any surface.'],
            ['Scooter', 'bike', null, 'Automatic, step-through and practical for urban riders.'],
            ['Naked', 'flame', 'images/hero/hero-night-naked.jpg', 'Upright stance, raw styling and punchy street performance.'],
            ['Electric', 'battery-charging', null, 'Zero-emission electric two-wheelers with low running costs.'],
        ];
        foreach ($rows as $i => [$name, $icon, $img, $desc]) {
            BikeCategory::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'icon' => $icon, 'image' => $img, 'description' => $desc, 'sort' => $i, 'is_active' => true,
            ]);
        }
    }
}
