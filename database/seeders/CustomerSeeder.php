<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\CustomerBike;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo customers (not for production). Password for all: "password". */
class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $roleId = Role::where('slug', 'customer')->value('id');

        // name, email, phone, [address: label, line, city, district, postcode], [bike: brand, model, year, reg, color, odometer, cc]
        $rows = [
            ['Arif Hossain', 'arif.hossain@example.test', '01715550101', ['Home', 'Flat 4B, House 21, Road 11, Dhanmondi', 'Dhaka', 'Dhaka', '1209'], ['Yamaha', 'R15 V3', 2021, 'Dhaka Metro-LA 41-2087', 'Racing Blue', 18400, 155]],
            ['Mehedi Hasan', 'mehedi.hasan@example.test', '01815550102', ['Home', 'House 7, Sector 11, Uttara', 'Dhaka', 'Dhaka', '1230'], ['Suzuki', 'Gixxer SF', 2020, 'Dhaka Metro-HA 33-1190', 'Matte Black', 27600, 155]],
            ['Tasnim Akter', 'tasnim.akter@example.test', '01915550103', ['Home', 'Road 3, Block C, Bashundhara R/A', 'Dhaka', 'Dhaka', '1229'], ['Honda', 'Dio', 2022, 'Dhaka Metro-LA 52-3341', 'Pearl Siren Blue', 9100, 110]],
            ['Fahim Ahmed', 'fahim.ahmed@example.test', '01615550104', ['Home', 'House 18, Mirpur DOHS', 'Dhaka', 'Dhaka', '1216'], ['Bajaj', 'Pulsar N250', 2023, 'Dhaka Metro-LA 60-7720', 'Brooklyn Black', 7800, 249]],
            ['Nabila Rahman', 'nabila.rahman@example.test', '01715550105', ['Home', '54 Zindabazar Main Road', 'Sylhet', 'Sylhet', '3100'], ['TVS', 'Apache RTR 160 4V', 2022, 'Sylhet Metro-HA 14-0821', 'Matte Black', 15200, 159]],
            ['Sabbir Khan', 'sabbir.khan@example.test', '01815550106', ['Home', 'Agrabad Commercial Area, CDA Avenue', 'Chattogram', 'Chattogram', '4100'], ['Royal Enfield', 'Classic 350', 2021, 'Chatta Metro-LA 11-5502', 'Halcyon Black', 21900, 349]],
            ['Rafiq Uddin', 'rafiq.uddin@example.test', '01915550107', ['Home', 'House 9, Shaheb Bazar', 'Rajshahi', 'Rajshahi', '6000'], ['Hero', 'Splendor Plus', 2020, 'Rajshahi Metro-HA 22-4410', 'Black with Purple', 38500, 97]],
            ['Sumaiya Islam', 'sumaiya.islam@example.test', '01615550108', ['Home', 'House 33, Road 27, Gulshan 1', 'Dhaka', 'Dhaka', '1212'], ['Honda', 'SP 125', 2023, 'Dhaka Metro-LA 71-1188', 'Matte Axis Grey', 6400, 124]],
            ['Imran Chowdhury', 'imran.chowdhury@example.test', '01715550109', ['Office', 'Level 6, BSRM Tower, Kawran Bazar', 'Dhaka', 'Dhaka', '1215'], ['KTM', 'Duke 250', 2022, 'Dhaka Metro-LA 55-9034', 'Electronic Orange', 12100, 249]],
            ['Jannatul Ferdous', 'jannatul.ferdous@example.test', '01815550110', ['Home', 'Boro Bazar Road, Khulna Sadar', 'Khulna', 'Khulna', '9000'], ['Yamaha', 'Fascino 125', 2023, 'Khulna Metro-HA 05-2176', 'Pearl White', 5300, 125]],
            ['Shakil Mahmud', 'shakil.mahmud@example.test', '01915550111', ['Home', 'House 61, Road 4, Mohammadpur', 'Dhaka', 'Dhaka', '1207'], ['Kawasaki', 'Ninja 400', 2021, 'Dhaka Metro-LA 48-6603', 'Lime Green', 14700, 399]],
            ['Nadia Sultana', 'nadia.sultana@example.test', '01615550112', ['Home', 'Court Road, Barishal Sadar', 'Barishal', 'Barishal', '8200'], ['Honda', 'CBR 150R', 2019, 'Barishal Metro-LA 09-1357', 'Pearl Spartan Red', 33100, 149]],
            ['Tanvir Alam', 'tanvir.alam@example.test', '01715550113', ['Home', 'House 2, Road 14, Banani', 'Dhaka', 'Dhaka', '1213'], ['Yamaha', 'MT-15', 2023, 'Dhaka Metro-LA 66-8421', 'Cyan Storm', 8800, 155]],
            ['Moushumi Haque', 'moushumi.haque@example.test', '01815550114', ['Home', 'Station Road, Gazipur Chowrasta', 'Gazipur', 'Gazipur', '1700'], ['Suzuki', 'Gixxer 155', 2022, 'Gazipur Metro-HA 31-5509', 'Metallic Blue', 16300, 155]],
            ['Kabir Hossain', 'kabir.hossain@example.test', '01915550115', ['Home', 'House 5, Lalmatia Block D', 'Dhaka', 'Dhaka', '1207'], ['Bajaj', 'Dominar 400', 2022, 'Dhaka Metro-LA 59-3017', 'Aurora Green', 19800, 373]],
        ];

        foreach ($rows as [$name, $email, $phone, $addr, $bike]) {
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'password', 'phone' => $phone, 'role_id' => $roleId, 'is_active' => true, 'email_verified_at' => now(),
            ]);
            $this->address($u, $name, $phone, $addr, true);
            $this->bike($u, $bike);
        }

        // Rich demo customer.
        $demo = User::where('email', 'customer@apex.test')->first();
        if ($demo) {
            $phone = $demo->phone ?: '01711000006';
            $this->address($demo, $demo->name, $phone, ['Home', 'House 14, Road 9, Dhanmondi', 'Dhaka', 'Dhaka', '1209'], true);
            $this->address($demo, $demo->name, $phone, ['Office', 'Level 3, Navana Tower, Gulshan Avenue', 'Dhaka', 'Dhaka', '1212'], false);
            $this->address($demo, $demo->name, $phone, ['Parents', '22 Station Road, Kotwali', 'Chattogram', 'Chattogram', '4000'], false);
            $this->bike($demo, ['Yamaha', 'R15 V3', 2022, 'Dhaka Metro-LA 45-1234', 'Racing Blue', 14200, 155]);
            $this->bike($demo, ['Honda', 'Dio', 2021, 'Dhaka Metro-LA 38-9876', 'Sports Red', 9800, 110]);
            $this->bike($demo, ['Royal Enfield', 'Classic 350', 2023, 'Dhaka Metro-LA 62-4455', 'Redditch Green', 5200, 349]);
        }
    }

    private function address(User $u, string $name, string $phone, array $a, bool $default): void
    {
        [$label, $line, $city, $district, $post] = $a;
        Address::updateOrCreate(['user_id' => $u->id, 'label' => $label], [
            'name' => $name, 'phone' => $phone, 'address_line' => $line, 'city' => $city, 'district' => $district, 'postcode' => $post, 'is_default' => $default,
        ]);
    }

    private function bike(User $u, array $b): void
    {
        [$brand, $model, $year, $reg, $color, $odo, $cc] = $b;
        $cb = CustomerBike::firstOrNew(['user_id' => $u->id, 'reg_no' => $reg]);
        $cb->fill(['brand' => $brand, 'model' => $model, 'year' => $year, 'color' => $color, 'odometer' => $odo]);
        $cb->forceFill(['engine_cc' => $cc])->save();
    }
}
