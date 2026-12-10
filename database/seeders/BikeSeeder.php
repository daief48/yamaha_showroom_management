<?php

namespace Database\Seeders;

use App\Enums\BikeCondition;
use App\Enums\InventoryType;
use App\Models\Bike;
use App\Models\BikeCategory;
use App\Models\Brand;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;

class BikeSeeder extends Seeder
{
    private const SPORT = ['images/bikes/yamaha-r6-blue.jpg', 'images/bikes/ducati-supersport-red.jpg', 'images/bikes/kawasaki-zx-racing.jpg', 'images/bikes/ktm-rc-white.jpg', 'images/bikes/yamaha-r-gold.jpg', 'images/bikes/kawasaki-ninja-green.jpg'];
    private const NAKED = ['images/hero/hero-night-naked.jpg', 'images/bikes/kawasaki-ninja-green.jpg', 'images/bikes/yamaha-r-gold.jpg', 'images/hero/hero-sunset-ride.jpg'];
    private const CRUISER = ['images/bikes/cruiser-blackout.jpg', 'images/hero/hero-desert-cruiser.jpg', 'images/hero/hero-sunset-ride.jpg', 'images/bikes/classic-retro-black.jpg'];
    private const COMMUTER = ['images/bikes/classic-retro-black.jpg', 'images/hero/hero-sunset-ride.jpg', 'images/bikes/cruiser-blackout.jpg', 'images/hero/hero-night-naked.jpg'];

    public function run(): void
    {
        $inventory = app(InventoryService::class);
        $brands = Brand::pluck('id', 'name');
        $cats = BikeCategory::pluck('id', 'name');

        // [brand, category, name, year, condition, price, discount, stock, cc, mileage, transmission, fuel, power, torque, top speed, weight, colors, description, featured, used(km, owners, regYear)]
        $rows = [
            ['Yamaha', 'Sports', 'Yamaha R15 V4', 2025, 'new', 630000, null, 6, 155, '45 km/l', '6-speed', 'Petrol', '18.4 PS @ 10,000 rpm', '14.2 Nm @ 7,500 rpm', '140 km/h', '141 kg', ['Racing Blue', 'Metallic Black', 'Dark Knight'], 'The R15 V4 brings R-series DNA to the 155cc class with a Variable Valve Actuation engine, traction control, quickshifter option and a slipper clutch.', true],
            ['Yamaha', 'Naked', 'Yamaha MT-15 V2', 2025, 'new', 545000, 530000, 5, 155, '47 km/l', '6-speed', 'Petrol', '18.4 PS @ 10,000 rpm', '14.1 Nm @ 7,500 rpm', '135 km/h', '141 kg', ['Cyan Storm', 'Metallic Black', 'Ice Fluo-Vermillion'], 'An aggressive Hyper Naked with a USD front fork, upright ergonomics and the punchy VVA engine from the R15.', true],
            ['Yamaha', 'Naked', 'Yamaha FZS V3', 2024, 'new', 378000, null, 9, 149, '50 km/l', '5-speed', 'Petrol', '12.4 PS @ 7,250 rpm', '13.3 Nm @ 5,500 rpm', '115 km/h', '137 kg', ['Matte Black', 'Cyan Blue', 'Metallic Red'], 'A muscular street fighter with LED lighting, Bluetooth-ready console and an effortless 149cc fuel-injected engine.', false],
            ['Yamaha', 'Scooter', 'Yamaha Fascino 125 Hybrid', 2025, 'new', 285000, null, 8, 125, '58 km/l', 'CVT', 'Petrol', '8.2 PS @ 6,500 rpm', '10.3 Nm @ 5,000 rpm', '95 km/h', '99 kg', ['Pearl White', 'Cyan Blue', 'Matte Grey'], 'A stylish, light scooter with a Smart Motor Generator hybrid assist, idle stop-start and under-seat storage.', false],
            ['Honda', 'Sports', 'Honda CBR 150R', 2024, 'new', 495000, 479000, 4, 149, '42 km/l', '6-speed', 'Petrol', '16.3 PS @ 9,000 rpm', '13.6 Nm @ 7,000 rpm', '130 km/h', '137 kg', ['Pearl Spartan Red', 'Matte Black'], 'A full-faired learner-friendly sportbike with a liquid-cooled DOHC engine and Honda\'s legendary refinement.', false],
            ['Honda', 'Commuter', 'Honda SP 125', 2025, 'new', 228000, null, 14, 124, '65 km/l', '5-speed', 'Petrol', '10.7 PS @ 7,500 rpm', '10.9 Nm @ 6,000 rpm', '102 km/h', '116 kg', ['Matte Axis Grey', 'Pearl Igneous Black', 'Sports Red'], 'Smooth PGM-FI engine, digital meter and Honda reliability make the SP 125 a superb all-day commuter.', true],
            ['Honda', 'Naked', 'Honda X-Blade', 2024, 'new', 352000, null, 6, 162, '48 km/l', '5-speed', 'Petrol', '13.7 PS @ 8,500 rpm', '13.9 Nm @ 6,000 rpm', '115 km/h', '142 kg', ['Matte Marvel Blue', 'Pearl Igneous Black'], 'Sharp, robot-inspired design with a full LED headlamp and a refined 162cc fuel-injected engine.', false],
            ['Honda', 'Scooter', 'Honda Dio', 2025, 'new', 208000, null, 12, 110, '60 km/l', 'CVT', 'Petrol', '7.8 PS @ 7,500 rpm', '9 Nm @ 5,500 rpm', '85 km/h', '103 kg', ['Pearl Siren Blue', 'Matte Axis Grey', 'Sports Red'], 'A sporty and practical scooter with Honda eSP technology and a spacious under-seat compartment.', false],
            ['Suzuki', 'Sports', 'Suzuki Gixxer SF 155', 2025, 'new', 425000, 409000, 7, 155, '45 km/l', '5-speed', 'Petrol', '13.4 PS @ 8,000 rpm', '13.8 Nm @ 6,000 rpm', '130 km/h', '135 kg', ['Metallic Triton Blue', 'Metallic Matte Black', 'Pearl Glacier White'], 'MotoGP-inspired Gixxer SF delivers sharp full-fairing looks, LED lights and a smooth, sporty 155cc engine.', true],
            ['Suzuki', 'Adventure', 'Suzuki V-Strom SX 250', 2024, 'new', 745000, null, 3, 249, '33 km/l', '6-speed', 'Petrol', '26.5 PS @ 9,300 rpm', '22.2 Nm @ 7,300 rpm', '140 km/h', '167 kg', ['Champion Yellow', 'Pearl Blaze Orange', 'Metallic Matte Black'], 'An accessible adventure tourer with a long-travel suspension, tall windscreen and a refined 250cc oil-cooled single.', false],
            ['Bajaj', 'Naked', 'Bajaj Pulsar N250', 2025, 'new', 372000, 359000, 8, 249, '38 km/l', '5-speed', 'Petrol', '24.5 PS @ 8,750 rpm', '21.5 Nm @ 6,500 rpm', '140 km/h', '162 kg', ['Brooklyn Black', 'Pearl Metallic White', 'Racing Red'], 'The Pulsar N250 adds a perimeter frame, USD forks, dual-channel ABS and a projector LED headlamp to the Pulsar legacy.', true],
            ['Bajaj', 'Cruiser', 'Bajaj Dominar 400', 2024, 'new', 565000, null, 3, 373, '30 km/l', '6-speed', 'Petrol', '40 PS @ 8,800 rpm', '35 Nm @ 6,500 rpm', '148 km/h', '193 kg', ['Aurora Green', 'Midnight Blue'], 'A sport-touring muscle bike with a 373cc triple-spark engine, slipper clutch, dual-channel ABS and comfortable ergonomics.', false],
            ['Bajaj', 'Commuter', 'Bajaj Discover 125', 2024, 'new', 172000, null, 15, 125, '68 km/l', '5-speed', 'Petrol', '11 PS @ 8,000 rpm', '11 Nm @ 6,000 rpm', '100 km/h', '116 kg', ['Black Red', 'Black Blue'], 'A fuel-efficient, easy-to-ride commuter backed by Bajaj\'s DTS-i engine technology.', false],
            ['TVS', 'Sports', 'TVS Apache RTR 160 4V', 2025, 'new', 298000, 289000, 10, 159, '45 km/l', '5-speed', 'Petrol', '17.5 PS @ 9,250 rpm', '14.8 Nm @ 7,250 rpm', '114 km/h', '145 kg', ['Matte Black', 'Racing Red', 'Metallic Blue'], 'Race-tuned oil-cooled engine, SmartXonnect Bluetooth console and ride modes in a class-leading 160cc package.', true],
            ['TVS', 'Sports', 'TVS Apache RR 310', 2025, 'new', 645000, null, 2, 312, '30 km/l', '6-speed', 'Petrol', '34 PS @ 9,700 rpm', '27.3 Nm @ 7,700 rpm', '160 km/h', '174 kg', ['Racing Red', 'Bomber Grey', 'Fury Yellow'], 'The flagship RR 310 comes with winglets, a quickshifter, cornering ABS, ride modes and a TFT dash.', true],
            ['TVS', 'Electric', 'TVS iQube ST', 2025, 'new', 385000, null, 5, null, '145 km/charge', 'Automatic', 'Electric', '4.4 kW', '140 Nm', '82 km/h', '118 kg', ['Pearl White', 'Titanium Grey', 'Copper Bronze'], 'A connected electric scooter with a 5.2 kWh battery, 7-inch TFT display, geo-fencing and fast home charging.', false],
            ['Hero', 'Naked', 'Hero Xtreme 160R 4V', 2025, 'new', 312000, null, 7, 163, '45 km/l', '6-speed', 'Petrol', '16.9 PS @ 8,500 rpm', '14.6 Nm @ 6,500 rpm', '117 km/h', '144 kg', ['Matte Black', 'Neon Blue', 'Red'], 'A lightweight street naked with a 4-valve oil-cooled engine, LED headlamp and a quick-shifting six-speed gearbox.', false],
            ['Hero', 'Commuter', 'Hero Splendor Plus', 2025, 'new', 142000, null, 25, 97, '80 km/l', '4-speed', 'Petrol', '8.0 PS @ 8,000 rpm', '8.05 Nm @ 6,000 rpm', '87 km/h', '112 kg', ['Black with Purple', 'Heavy Grey', 'Candy Blazing Red'], 'The commuter that moves the nation: unmatched fuel economy, i3S idle-stop technology and low running costs.', false],
            ['Hero', 'Electric', 'Hero Vida V1 Pro', 2025, 'new', 365000, 349000, 4, null, '110 km/charge', 'Automatic', 'Electric', '6 kW', '25 Nm', '80 km/h', '125 kg', ['Matte White', 'Matte Black', 'Sporty Red'], 'A swappable-battery electric scooter with a 7-inch touchscreen, cruise control and several ride modes.', false],
            ['KTM', 'Naked', 'KTM Duke 250', 2025, 'new', 595000, null, 3, 249, '33 km/l', '6-speed', 'Petrol', '31 PS @ 9,250 rpm', '25 Nm @ 7,250 rpm', '145 km/h', '167 kg', ['Electronic Orange', 'Dark Galvano'], 'Ready-to-race Austrian muscle: a trellis frame, slipper clutch and a punchy 250cc single with a full TFT dash.', true],
            ['KTM', 'Sports', 'KTM RC 390', 2025, 'new', 950000, 925000, 2, 373, '28 km/l', '6-speed', 'Petrol', '43 PS @ 9,000 rpm', '37 Nm @ 7,000 rpm', '180 km/h', '172 kg', ['Factory Racing Blue', 'Ceramic White'], 'A track-capable supersport with traction control, cornering ABS, quickshifter and a superbike-like fairing.', true],
            ['Royal Enfield', 'Cruiser', 'Royal Enfield Classic 350', 2025, 'new', 645000, null, 5, 349, '35 km/l', '5-speed', 'Petrol', '20.2 PS @ 6,100 rpm', '27 Nm @ 4,000 rpm', '114 km/h', '195 kg', ['Halcyon Black', 'Redditch Green', 'Chrome Bronze'], 'The iconic long-stroke thumper, now with the refined J-series engine, dual-channel ABS and timeless retro styling.', true],
            ['Royal Enfield', 'Adventure', 'Royal Enfield Himalayan 450', 2025, 'new', 1120000, null, 2, 452, '29 km/l', '6-speed', 'Petrol', '40 PS @ 8,000 rpm', '40 Nm @ 5,500 rpm', '160 km/h', '196 kg', ['Kamet White', 'Slate Himalayan Salt', 'Hanle Black'], 'A purpose-built adventure motorcycle with the liquid-cooled Sherpa 450 engine, ride-by-wire and a round TFT.', true],
            ['Kawasaki', 'Sports', 'Kawasaki Ninja 400', 2024, 'new', 1150000, 1099000, 2, 399, '24 km/l', '6-speed', 'Petrol', '49 PS @ 10,000 rpm', '38 Nm @ 8,000 rpm', '188 km/h', '168 kg', ['Lime Green', 'Metallic Carbon Grey'], 'Ninja looks, a sweet parallel twin and a slipper clutch make this the benchmark entry-level sportbike.', true],
            ['Kawasaki', 'Naked', 'Kawasaki Z650', 2024, 'new', 1385000, null, 2, 649, '21 km/l', '6-speed', 'Petrol', '68 PS @ 8,000 rpm', '64 Nm @ 6,700 rpm', '195 km/h', '188 kg', ['Metallic Spark Black', 'Candy Lime Green'], 'A friendly mid-weight naked with a lively parallel twin, a trellis frame and a 4.3-inch TFT with smartphone connectivity.', false],
            ['Ducati', 'Sports', 'Ducati Panigale V2', 2025, 'new', 3850000, null, 1, 955, '17 km/l', '6-speed', 'Petrol', '155 PS @ 10,750 rpm', '104 Nm @ 9,000 rpm', '270 km/h', '200 kg', ['Ducati Red', 'White Rosso'], 'A middleweight superbike with a 955cc Superquadro twin, Brembo brakes, Ohlins suspension and a full electronics suite.', true],
            ['Ducati', 'Cruiser', 'Ducati Scrambler Icon', 2024, 'new', 2250000, 2149000, 1, 803, '18 km/l', '6-speed', 'Petrol', '73 PS @ 8,250 rpm', '66 Nm @ 5,750 rpm', '190 km/h', '185 kg', ['Atomic Tangerine', 'Ducati Red'], 'The original modern scrambler: a punchy air-cooled L-twin wrapped in pure retro Italian style.', false],
            // ---- pre-owned ----
            ['Yamaha', 'Sports', 'Yamaha R15 V3 (Pre-owned)', 2021, 'used', 395000, null, 1, 155, '42 km/l', '6-speed', 'Petrol', '18.6 PS @ 10,000 rpm', '14.1 Nm @ 8,500 rpm', '136 km/h', '142 kg', ['Racing Blue'], 'Single-owner R15 V3 serviced only at authorised centers; paperwork complete, tyres at 70%.', false, [14200, 1, 2021]],
            ['Suzuki', 'Sports', 'Suzuki Gixxer SF (Pre-owned)', 2020, 'used', 238000, 229000, 1, 155, '44 km/l', '5-speed', 'Petrol', '13.4 PS @ 8,000 rpm', '14 Nm @ 6,000 rpm', '125 km/h', '134 kg', ['Matte Black'], 'Clean, well maintained Gixxer SF with new chain-sprocket kit and fresh service. Tax token valid.', false, [26800, 1, 2020]],
            ['Honda', 'Sports', 'Honda CBR 150R (Pre-owned)', 2019, 'used', 255000, null, 1, 149, '40 km/l', '6-speed', 'Petrol', '16.3 PS @ 9,000 rpm', '13.6 Nm @ 7,000 rpm', '130 km/h', '137 kg', ['Pearl Spartan Red'], 'Second-owner CBR 150R in good running condition. Showroom-inspected with a 3-month service warranty.', false, [31500, 2, 2019]],
            ['Bajaj', 'Naked', 'Bajaj Pulsar 150 (Pre-owned)', 2018, 'used', 128000, 119000, 1, 149, '48 km/l', '5-speed', 'Petrol', '14 PS @ 8,000 rpm', '13.4 Nm @ 6,000 rpm', '110 km/h', '144 kg', ['Black Red'], 'Reliable daily rider with fresh paint, new battery and recent tyre change. Two previous owners.', false, [42300, 2, 2018]],
            ['Royal Enfield', 'Cruiser', 'Royal Enfield Classic 350 (Pre-owned)', 2020, 'used', 395000, null, 1, 346, '33 km/l', '5-speed', 'Petrol', '19.8 PS @ 5,250 rpm', '28 Nm @ 4,000 rpm', '105 km/h', '195 kg', ['Stealth Black'], 'Well kept single-owner Classic 350 with leather saddle bags and engine guard included.', false, [19800, 1, 2020]],
            ['TVS', 'Sports', 'TVS Apache RTR 160 (Pre-owned)', 2021, 'used', 168000, null, 1, 159, '46 km/l', '5-speed', 'Petrol', '15.8 PS @ 8,500 rpm', '13.9 Nm @ 6,500 rpm', '110 km/h', '137 kg', ['Matte Blue'], 'Excellent condition Apache with ABS, one owner and a verified service history.', false, [17500, 1, 2021]],
        ];

        foreach ($rows as $i => $r) {
            [$brand, $cat, $name, $year, $cond, $price, $disc, $stock, $cc, $mileage, $trans, $fuel, $power, $torque, $top, $weight, $colors, $desc, $featured] = array_slice($r, 0, 19);
            $used = $r[19] ?? null;

            $pool = match ($cat) {
                'Sports' => self::SPORT, 'Cruiser', 'Adventure' => self::CRUISER, 'Naked' => self::NAKED, default => self::COMMUTER,
            };
            $gallery = [];
            $n = 2 + ($i % 3); // 2-4 images
            for ($g = 0; $g < $n; $g++) {
                $gallery[] = $pool[($i + $g) % count($pool)];
            }
            $gallery = array_values(array_unique($gallery));
            if (count($gallery) < 2) {
                $gallery[] = $pool[($i + 1) % count($pool)];
            }

            $bike = Bike::firstOrNew(['sku' => 'BK-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)]);
            $isNew = ! $bike->exists;
            $bike->fill([
                'brand_id' => $brands[$brand], 'bike_category_id' => $cats[$cat], 'name' => $name, 'model_year' => $year,
                'condition' => BikeCondition::from($cond), 'price' => $price, 'discount_price' => $disc,
                'engine_cc' => $cc, 'mileage' => $mileage, 'transmission' => $trans, 'fuel_type' => $fuel,
                'power' => $power, 'torque' => $torque, 'top_speed' => $top, 'weight' => $weight, 'colors' => $colors,
                'description' => $desc, 'thumbnail' => $gallery[0], 'is_featured' => $featured, 'is_active' => true,
                'used_km' => $used[0] ?? null, 'owner_count' => $used[1] ?? null, 'reg_year' => $used[2] ?? null,
            ]);
            if ($isNew) {
                $bike->stock = 0;
                $bike->views = 80 + (($i * 137) % 1800);
            }
            $bike->save();

            // gallery
            $bike->images()->delete();
            foreach ($gallery as $sort => $path) {
                $bike->images()->create(['path' => $path, 'alt' => $name.' - view '.($sort + 1), 'sort' => $sort]);
            }

            // specifications
            $bike->specifications()->delete();
            foreach ($this->specs($cat, $cc, $fuel, $trans, $power, $torque, $top, $mileage, $weight) as $s => [$group, $key, $value]) {
                $bike->specifications()->create(['group' => $group, 'key' => $key, 'value' => $value, 'sort' => $s]);
            }

            // opening stock (ledger entry) only when the bike is created
            if ($isNew && $stock > 0) {
                $inventory->increase($bike, $stock, InventoryType::Purchase, 'OPENING', 'Opening stock', null);
            }
        }
    }

    /** @return list<array{0:string,1:string,2:string}> */
    private function specs(string $cat, ?int $cc, string $fuel, string $trans, string $power, string $torque, string $top, string $mileage, string $weight): array
    {
        $electric = $fuel === 'Electric';
        $big = ($cc ?? 0) >= 300;
        $s = [];
        if ($electric) {
            $s[] = ['Motor & Battery', 'Motor power', $power];
            $s[] = ['Motor & Battery', 'Peak torque', $torque];
            $s[] = ['Motor & Battery', 'Range (certified)', $mileage];
            $s[] = ['Motor & Battery', 'Charging time (0-80%)', '4 hr 30 min'];
        } else {
            $s[] = ['Engine', 'Displacement', $cc.' cc'];
            $s[] = ['Engine', 'Max power', $power];
            $s[] = ['Engine', 'Max torque', $torque];
            $s[] = ['Engine', 'Cooling', $cc >= 150 ? 'Liquid / oil cooled' : 'Air cooled'];
            $s[] = ['Engine', 'Fuel system', 'Electronic fuel injection'];
        }
        $s[] = ['Performance', 'Top speed', $top];
        $s[] = ['Performance', 'Mileage', $mileage];
        $s[] = ['Performance', 'Transmission', $trans];
        $s[] = ['Dimensions', 'Kerb weight', $weight];
        $s[] = ['Dimensions', 'Seat height', match ($cat) { 'Adventure' => '835 mm', 'Cruiser' => '790 mm', 'Scooter', 'Electric' => '770 mm', 'Sports' => '800 mm', default => '795 mm' }];
        $s[] = ['Dimensions', 'Fuel tank', $electric ? 'n/a' : (in_array($cat, ['Scooter'], true) ? '5.2 L' : ($big ? '13 L' : '11 L'))];
        $s[] = ['Chassis', 'Front brake', $big ? 'Dual-channel ABS, 300 mm disc' : ($cat === 'Commuter' ? 'Drum / 240 mm disc' : '282 mm disc, single-channel ABS')];
        $s[] = ['Chassis', 'Rear brake', $cat === 'Commuter' ? '130 mm drum' : '220 mm disc'];
        $s[] = ['Chassis', 'Tyres', $big ? '110/70-17 front, 150/60-17 rear' : '100/80-17 front, 140/70-17 rear'];
        $s[] = ['Features', 'Instrument console', $big || $electric ? 'Full digital TFT' : 'Digital LCD'];
        $s[] = ['Features', 'Lighting', 'Full LED'];

        return $s;
    }
}
