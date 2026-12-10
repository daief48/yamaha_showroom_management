<?php

namespace Database\Seeders;

use App\Models\Mechanic;
use Illuminate\Database\Seeder;

class MechanicSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Md. Abdul Karim', '01712345601', 'karim.mechanic@apexmotors.test', 'Engine overhaul & diagnostics'],
            ['Shafiqul Islam', '01812345602', 'shafiq.mechanic@apexmotors.test', 'Brakes & suspension'],
            ['Rubel Mia', '01912345603', 'rubel.mechanic@apexmotors.test', 'Electricals & EFI tuning'],
            ['Jahangir Alam', '01512345604', 'jahangir.mechanic@apexmotors.test', 'Superbike service (Kawasaki, Ducati, KTM)'],
            ['Nazmul Hasan', '01612345605', 'nazmul.mechanic@apexmotors.test', 'Washing, detailing & general service'],
        ];
        foreach ($rows as [$name, $phone, $email, $spec]) {
            Mechanic::updateOrCreate(['email' => $email], ['name' => $name, 'phone' => $phone, 'specialty' => $spec, 'is_active' => true]);
        }
    }
}
