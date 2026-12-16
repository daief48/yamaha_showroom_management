<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // [name, email, role slug, phone, password?] — password defaults to 'password'.
        $accounts = [
            ['Apex Admin', 'admin@gmail.com', 'super_admin', '01700000000', '12345678'],
            ['Apex Super Admin', 'admin@apex.test', 'super_admin', '01711000001'],
            ['Rahim Chowdhury', 'manager@apex.test', 'manager', '01711000002'],
            ['Tanvir Ahmed', 'sales@apex.test', 'sales', '01711000003'],
            ['Kamal Hossain', 'workshop@apex.test', 'workshop', '01711000004'],
            ['Nusrat Jahan', 'content@apex.test', 'content', '01711000005'],
            ['Sadia Rahman', 'customer@apex.test', 'customer', '01711000006'],
        ];

        foreach ($accounts as $acc) {
            [$name, $email, $role, $phone] = $acc;
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $acc[4] ?? 'password',
                'phone' => $phone,
                'role_id' => Role::where('slug', $role)->value('id'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }
    }
}
