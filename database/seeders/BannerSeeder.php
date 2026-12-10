<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Ride the extraordinary', 'New 2025 R15 V4, Gixxer SF and Apache RTR now in the showroom.', 'images/hero/hero-sunset-ride.jpg', 'Explore bikes', '/bikes'],
            ['Genuine parts, delivered fast', 'Helmets, tyres, brakes and lubricants. Free delivery over ৳5,000.', 'images/hero/hero-night-naked.jpg', 'Shop parts', '/parts'],
            ['Book your service online', 'Basic, Standard and Premium packages with certified mechanics.', 'images/services/workshop-mechanic.jpg', 'See packages', '/service/packages'],
            ['Cruise in style', 'Royal Enfield, Ducati Scrambler and more. Book a test ride today.', 'images/hero/hero-desert-cruiser.jpg', 'Book a test ride', '/test-ride'],
        ];
        foreach ($rows as $i => [$title, $sub, $img, $cta, $url]) {
            Banner::updateOrCreate(['title' => $title], ['subtitle' => $sub, 'image' => $img, 'cta_text' => $cta, 'cta_url' => $url, 'sort' => $i, 'is_active' => true]);
        }
    }
}
