<?php

namespace Database\Seeders;

use App\Enums\InventoryType;
use App\Models\Bike;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $inventory = app(InventoryService::class);
        $brands = Brand::pluck('id', 'name');
        $cats = ProductCategory::pluck('id', 'slug');
        $bikes = Bike::with('brand')->get();

        // [sku, name, category, brand|null, price, discount, stock, low-threshold, weight, description, compat (ALL | brand/model tokens), featured]
        $rows = [
            // Spark plugs
            ['APX-SP-001', 'NGK Iridium Spark Plug CR8EIX', 'Spark Plugs', null, 1450, null, 40, 8, '60 g', 'Long-life iridium plug for quick starts and a stable idle in 150-250cc engines.', ['R15', 'MT-15', 'Gixxer', 'Duke', 'Apache'], true],
            ['APX-SP-002', 'NGK Standard Spark Plug CPR8EA-9', 'Spark Plugs', null, 420, null, 80, 15, '45 g', 'Reliable standard-grade plug for 110-160cc commuters.', ['Honda', 'Hero', 'Bajaj'], false],
            ['APX-SP-003', 'Bosch Platinum Spark Plug UR5DC', 'Spark Plugs', null, 580, 520, 55, 10, '48 g', 'Platinum-tipped plug with improved cold-start performance.', ['Pulsar', 'Discover', 'FZS', 'Apache'], false],
            // Filters
            ['APX-FL-001', 'Yamaha Genuine Oil Filter (R15 / MT-15)', 'Air & Oil Filters', 'Yamaha', 650, null, 35, 8, '120 g', 'Genuine OEM cartridge oil filter for the 155cc VVA engine.', ['R15', 'MT-15'], false],
            ['APX-FL-002', 'K&N High-Flow Air Filter (150cc)', 'Air & Oil Filters', null, 4200, 3900, 12, 4, '210 g', 'Washable, reusable high-flow cotton air filter with a lifetime cleaning kit option.', ['R15', 'Gixxer', 'FZS', 'Apache'], true],
            ['APX-FL-003', 'Honda Genuine Air Filter Element (SP 125)', 'Air & Oil Filters', 'Honda', 780, null, 22, 6, '95 g', 'OEM paper air filter element for the SP 125 and Dio.', ['SP 125', 'Dio'], false],
            ['APX-FL-004', 'Hiflo Oil Filter HF-131 (Kawasaki Ninja / Z)', 'Air & Oil Filters', null, 920, null, 18, 5, '110 g', 'High-capacity oil filter for Kawasaki 400-650cc twins.', ['Kawasaki'], false],
            // Clutch & chain
            ['APX-CC-001', 'DID 428 Gold Chain 128 Links', 'Clutch & Chain Kits', null, 3600, 3350, 20, 5, '1.1 kg', 'Japanese X-ring-like durability for 125-200cc bikes; gold finish.', ['Pulsar', 'Apache', 'Gixxer', 'FZS', 'Discover'], true],
            ['APX-CC-002', 'RK 520 Chain & Sprocket Set (Dominar / Duke)', 'Clutch & Chain Kits', null, 7800, null, 8, 3, '2.4 kg', 'Matched chain and sprocket kit for 250-400cc motorcycles.', ['Dominar', 'Duke', 'RC 390', 'Ninja 400'], false],
            ['APX-CC-003', 'Hero Splendor Plus Clutch Plate Set', 'Clutch & Chain Kits', 'Hero', 1250, null, 26, 6, '420 g', 'Genuine friction plate set for Splendor and Passion series.', ['Splendor'], false],
            ['APX-CC-004', 'Rolon Heavy-Duty Clutch Cable', 'Clutch & Chain Kits', null, 380, null, 45, 10, '90 g', 'Smooth operation cable with a Teflon-coated liner.', ['ALL'], false],
            // Brake pads
            ['APX-BP-001', 'Brembo Sintered Front Brake Pads (Sport)', 'Brake Pads', null, 4900, 4500, 14, 4, '240 g', 'Sintered compound for strong bite and fade resistance on sport bikes.', ['R15', 'Gixxer', 'Apache', 'Duke', 'CBR'], true],
            ['APX-BP-002', 'EBC Organic Rear Brake Pads', 'Brake Pads', null, 1850, null, 25, 6, '130 g', 'Quiet organic compound, gentle on discs.', ['Yamaha', 'Suzuki', 'TVS'], false],
            ['APX-BP-003', 'Bajaj Pulsar Genuine Front Disc Pads', 'Brake Pads', 'Bajaj', 980, null, 30, 8, '150 g', 'Genuine replacement front disc pads for Pulsar 150/180/220/NS/N250.', ['Pulsar'], false],
            ['APX-BP-004', 'Honda SP 125 Brake Shoe Set', 'Brake Pads', 'Honda', 540, null, 38, 8, '260 g', 'OEM drum brake shoes for the SP 125 and Shine.', ['SP 125'], false],
            // Discs
            ['APX-BD-001', 'Floating Front Brake Disc 282 mm', 'Brake Discs', null, 6800, null, 6, 3, '720 g', 'Stainless steel floating disc for 150-200cc sports bikes.', ['R15', 'Gixxer', 'Apache'], false],
            ['APX-BD-002', 'Kawasaki Ninja 400 Rear Brake Disc', 'Brake Discs', 'Kawasaki', 9200, null, 3, 3, '650 g', 'Genuine rear disc for Ninja 400 / Z400.', ['Ninja 400'], false],
            // Fluids & levers
            ['APX-BF-001', 'Motul RBF 600 Racing Brake Fluid 500 ml', 'Brake Fluid & Levers', null, 2350, 2150, 18, 5, '600 g', 'DOT 4 racing brake fluid with a 312C dry boiling point.', ['ALL'], false],
            ['APX-BF-002', 'CNC Adjustable Brake Lever (Pair)', 'Brake Fluid & Levers', null, 2400, null, 9, 3, '180 g', 'Six-position adjustable levers in anodised red/black.', ['R15', 'MT-15', 'Gixxer', 'Apache'], false],
            // Tyres
            ['APX-TY-001', 'MRF Revz-C 100/80-17 Front Tyre', 'Tyres', null, 4300, null, 16, 4, '3.2 kg', 'Sticky radial-pattern tyre for sport commuters; tubeless.', ['R15', 'Gixxer', 'Apache', 'FZS'], true],
            ['APX-TY-002', 'MRF Revz-C 140/70-17 Rear Tyre', 'Tyres', null, 6100, 5850, 14, 4, '4.5 kg', 'Wide rear tyre with great wet grip; tubeless.', ['R15', 'Gixxer', 'FZS', 'Apache'], false],
            ['APX-TY-003', 'Michelin Pilot Street 2 100/80-17', 'Tyres', null, 5900, null, 10, 3, '3.1 kg', 'Premium road tyre with excellent wet braking.', ['R15', 'MT-15', 'Duke', 'Pulsar'], false],
            ['APX-TY-004', 'CEAT Zoom Plus 2.75-18 Commuter Tyre', 'Tyres', null, 2150, null, 34, 8, '2.8 kg', 'Durable tube-type tyre for Splendor, Discover and CD-class bikes.', ['Splendor', 'Discover', 'SP 125'], false],
            ['APX-TY-005', 'TVS Eurogrip Scooter Tyre 90/90-12', 'Tyres', null, 2650, null, 20, 5, '2.6 kg', 'Tubeless scooter tyre with a long-wearing compound.', ['Dio', 'Fascino', 'iQube', 'Vida'], false],
            ['APX-TY-006', 'Pirelli Diablo Rosso III 150/60-17', 'Tyres', null, 14500, null, 4, 3, '5.0 kg', 'Dual-compound sport tyre for 300-650cc bikes.', ['Ninja 400', 'Z650', 'RC 390', 'RR 310'], false],
            // Tubes & rims
            ['APX-TR-001', 'Michelin 17-inch Inner Tube', 'Tubes & Rims', null, 520, null, 60, 12, '260 g', 'Butyl inner tube for 17-inch wheels (80/90-17 to 110/90-17).', ['ALL'], false],
            ['APX-TR-002', 'Alloy Wheel Rim 17 x 1.6 (Front)', 'Tubes & Rims', null, 7400, 6990, 5, 3, '2.2 kg', 'Cast alloy front rim in matte black.', ['Pulsar', 'FZS', 'Gixxer'], false],
            // Batteries
            ['APX-BT-001', 'Exide Xplore 12V 5Ah Battery', 'Batteries', null, 3400, null, 22, 5, '1.6 kg', 'Maintenance-free sealed battery for 125-160cc bikes.', ['Honda', 'Suzuki', 'Yamaha', 'Bajaj'], true],
            ['APX-BT-002', 'Amaron Pro Bike Rider 12V 9Ah Battery', 'Batteries', null, 4800, 4500, 11, 4, '2.4 kg', 'Higher-capacity battery for 250-400cc bikes with ABS and LED lighting.', ['Duke', 'Dominar', 'Himalayan', 'Classic'], false],
            ['APX-BT-003', 'Lithium LiFePO4 Starter Battery 12V 4Ah', 'Batteries', null, 9800, null, 3, 3, '420 g', 'Ultra-light lithium battery for track-day and sport bikes.', ['R15', 'RC 390', 'Ninja 400'], false],
            // Lighting
            ['APX-LT-001', 'Philips LED Headlight H4 Bulb', 'Lighting', null, 2800, 2550, 24, 6, '95 g', 'Plug-and-play 6000K LED headlight conversion bulb.', ['Pulsar', 'Discover', 'Splendor', 'SP 125'], true],
            ['APX-LT-002', 'Auxiliary LED Fog Light Pair with Switch', 'Lighting', null, 3200, null, 15, 4, '380 g', 'Waterproof dual fog lights with a handlebar switch harness.', ['ALL'], false],
            ['APX-LT-003', 'Flowing LED Turn Signal Indicators', 'Lighting', null, 1250, null, 28, 6, '120 g', 'Sequential LED indicators with a built-in resistor.', ['ALL'], false],
            // Switches & horns
            ['APX-SW-001', 'Bosch Dual-Tone Horn 12V', 'Switches & Horns', null, 1450, null, 20, 5, '580 g', 'Loud, durable twin-tone horn. Universal fitment.', ['ALL'], false],
            ['APX-SW-002', 'Handlebar Kill / Start Switch Assembly', 'Switches & Horns', null, 980, null, 12, 4, '210 g', 'Replacement right-hand switch assembly with a wiring pigtail.', ['Pulsar', 'Discover', 'FZS'], false],
            // Helmets
            ['APX-HM-001', 'Studds Thunder D2 Full-Face Helmet', 'Helmets', null, 3450, 3190, 18, 5, '1.4 kg', 'ISI-certified full-face helmet with a scratch-resistant visor.', ['ALL'], true],
            ['APX-HM-002', 'Steelbird SBH-17 Terminator Helmet', 'Helmets', null, 2850, null, 22, 5, '1.35 kg', 'Aerodynamic full-face helmet with an anti-fog visor.', ['ALL'], false],
            ['APX-HM-003', 'Vega Cliff Modular Flip-Up Helmet', 'Helmets', null, 4600, 4290, 9, 3, '1.6 kg', 'Flip-up modular helmet with an inner sun visor for touring.', ['ALL'], false],
            ['APX-HM-004', 'LS2 FF353 Rapid Full-Face Helmet', 'Helmets', null, 11500, null, 4, 3, '1.45 kg', 'ECE-rated lightweight helmet in HPFC shell.', ['ALL'], true],
            ['APX-HM-005', 'Studds Ninja Open-Face Helmet', 'Helmets', null, 1850, null, 0, 5, '1.0 kg', 'Open-face helmet with a quick-release strap. Currently sold out.', ['ALL'], false],
            // Gloves
            ['APX-GL-001', 'Royal Enfield Riding Gloves (Pair)', 'Gloves', 'Royal Enfield', 2650, null, 16, 4, '220 g', 'Knuckle-protected leather gloves, touch-screen compatible.', ['ALL'], false],
            ['APX-GL-002', 'Alpinestars SMX-1 Air Gloves', 'Gloves', null, 5900, 5500, 7, 3, '180 g', 'Mesh-ventilated summer gloves with carbon knuckle protection.', ['ALL'], false],
            ['APX-GL-003', 'Rynox Stealth Evo Gloves', 'Gloves', null, 3800, null, 2, 4, '210 g', 'Hard-armour riding gloves with a wrist closure.', ['ALL'], false],
            // Jackets
            ['APX-JK-001', 'Rynox Tornado Pro Riding Jacket', 'Jackets', null, 12500, 11900, 6, 3, '2.1 kg', 'CE-armoured textile jacket with a removable thermal liner.', ['ALL'], true],
            ['APX-JK-002', 'Solace Rain Suit (Jacket + Pants)', 'Jackets', null, 2450, null, 30, 6, '900 g', 'Waterproof two-piece rain suit with reflective piping.', ['ALL'], false],
            ['APX-JK-003', 'Royal Enfield Streetwind Eco Jacket', 'Jackets', 'Royal Enfield', 8900, null, 5, 3, '1.7 kg', 'Mesh-and-leather jacket with removable elbow/shoulder armour.', ['ALL'], false],
            // Engine oil
            ['APX-OL-001', 'Motul 7100 10W-40 4T Synthetic 1 L', 'Engine Oil', null, 2250, 2100, 60, 12, '900 g', '100% synthetic ester-based oil for high-revving bikes.', ['ALL'], true],
            ['APX-OL-002', 'Castrol Power1 20W-50 4T 1 L', 'Engine Oil', null, 1150, null, 90, 15, '900 g', 'Semi-synthetic oil for everyday protection in 100-250cc engines.', ['ALL'], false],
            ['APX-OL-003', 'Yamalube RX 10W-40 Semi-Synthetic 1 L', 'Engine Oil', 'Yamaha', 1450, null, 45, 10, '900 g', 'Genuine Yamaha-recommended oil with a JASO MA2 rating.', ['Yamaha'], false],
            ['APX-OL-004', 'Honda Genuine 10W-30 MA Oil 0.9 L', 'Engine Oil', 'Honda', 980, null, 50, 10, '850 g', 'Genuine Honda oil formulated for wet-clutch engines.', ['Honda'], false],
            ['APX-OL-005', 'Shell Advance AX7 10W-40 800 ml (Scooter)', 'Engine Oil', null, 780, null, 3, 8, '720 g', 'Scooter-specific oil; low stock, reorder placed.', ['Dio', 'Fascino'], false],
            // Chain lube & cleaners
            ['APX-CL-001', 'Motul C2 Chain Lube 400 ml', 'Chain Lube & Cleaners', null, 1450, null, 40, 8, '380 g', 'Sticky, low-fling chain lubricant for all conditions.', ['ALL'], false],
            ['APX-CL-002', 'Motul C1 Chain Clean 400 ml', 'Chain Lube & Cleaners', null, 1250, null, 28, 6, '350 g', 'Fast-acting chain cleaner that is safe for O-rings.', ['ALL'], false],
            ['APX-CL-003', 'Meguiar\'s Bike Wash & Wax 473 ml', 'Chain Lube & Cleaners', null, 1650, 1490, 21, 5, '520 g', 'pH-balanced wash and wax for painted and plastic surfaces.', ['ALL'], false],
            // Mirrors & guards
            ['APX-MG-001', 'Convex Rear-View Mirror Pair (10 mm)', 'Mirrors & Guards', null, 880, null, 32, 8, '240 g', 'Wide-angle convex mirrors with a standard 10 mm thread.', ['ALL'], false],
            ['APX-MG-002', 'Crash Guard / Engine Slider Set', 'Mirrors & Guards', null, 4200, 3950, 10, 3, '1.2 kg', 'Powder-coated steel crash bars with frame-slider pads.', ['R15', 'MT-15', 'Duke', 'Gixxer'], false],
            ['APX-MG-003', 'Alloy Hand Guard Set', 'Mirrors & Guards', null, 2850, null, 8, 3, '640 g', 'Aluminium hand guards with LED indicators.', ['Himalayan', 'V-Strom', 'Dominar'], false],
            // Covers & mounts
            ['APX-CM-001', 'Waterproof Bike Body Cover (L)', 'Covers & Mounts', null, 1450, null, 26, 6, '620 g', 'UV-resistant, windproof cover with elastic hem and lock-hole.', ['ALL'], false],
            ['APX-CM-002', 'Aluminium Phone Mount with USB Charger', 'Covers & Mounts', null, 1650, 1490, 19, 5, '260 g', 'Vibration-damped handlebar mount with a 2.1 A USB port.', ['ALL'], true],
            ['APX-CM-003', 'Paddock Stand Rear (Universal)', 'Covers & Mounts', null, 5400, null, 5, 3, '4.8 kg', 'Steel rear paddock stand for chain maintenance.', ['ALL'], false],
            // Luggage
            ['APX-LG-001', 'Rynox Tank Bag 8 L (Magnetic)', 'Luggage', null, 4900, null, 8, 3, '650 g', 'Magnetic tank bag with a rain cover and map pocket.', ['R15', 'Duke', 'Gixxer', 'Ninja 400', 'Z650'], false],
            ['APX-LG-002', 'Givi 36L Top Case with Plate', 'Luggage', null, 11800, 10900, 4, 3, '3.0 kg', 'Lockable top box with a universal mounting plate.', ['Himalayan', 'Dominar', 'V-Strom', 'Classic'], true],
            ['APX-LG-003', 'Waterproof Saddlebag Pair 40 L', 'Luggage', null, 7600, null, 0, 3, '2.2 kg', 'Roll-top waterproof saddlebags for touring; out of stock.', ['Classic', 'Himalayan', 'Meteor'], false],
        ];

        $thumbFor = function (string $cat): ?string {
            return match ($cat) {
                'Tyres', 'Tubes & Rims' => 'images/parts/tires-stack.jpg',
                'Brake Pads', 'Brake Discs', 'Brake Fluid & Levers' => 'images/parts/wheel-fork-detail.jpg',
                'Clutch & Chain Kits', 'Spark Plugs', 'Air & Oil Filters', 'Engine Oil', 'Chain Lube & Cleaners' => 'images/services/workshop-mechanic.jpg',
                default => null,
            };
        };

        foreach ($rows as $r) {
            [$sku, $name, $cat, $brand, $price, $disc, $stock, $low, $weight, $desc, $compat, $featured] = $r;
            $p = Product::firstOrNew(['sku' => $sku]);
            $isNew = ! $p->exists;
            $p->fill([
                'product_category_id' => $cats[Str::slug($cat)], 'brand_id' => $brand ? $brands[$brand] : null, 'name' => $name,
                'price' => $price, 'discount_price' => $disc, 'low_stock_threshold' => $low, 'weight' => $weight,
                'description' => $desc, 'thumbnail' => $thumbFor($cat), 'is_featured' => $featured, 'is_active' => true,
            ]);
            if ($isNew) {
                $p->stock = 0;
                $p->views = 20 + (crc32($sku) % 900);
            }
            $p->save();

            if ($p->thumbnail) {
                $p->images()->delete();
                $p->images()->create(['path' => $p->thumbnail, 'alt' => $name, 'sort' => 0]);
            }

            if ($isNew && $stock > 0) {
                $inventory->increase($p, $stock, InventoryType::Purchase, 'OPENING', 'Opening stock', null);
            }

            // compatibility (ALL = universal fit: link to every active bike)
            $ids = collect();
            foreach ($compat as $token) {
                if ($token === 'ALL') {
                    $ids = $bikes->pluck('id');
                    break;
                }
                $ids = $ids->merge($bikes->filter(fn ($b) => $b->brand->name === $token || stripos($b->name, $token) !== false)->pluck('id'));
            }
            $p->compatibleBikes()->sync($ids->unique()->values()->all());
        }
    }
}
