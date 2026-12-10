<?php

namespace Database\Seeders;

use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $svc = app(SettingsService::class);
        $groups = [
            'general' => [
                'site_name' => 'Apex Motors', 'site_tagline' => 'Ride the extraordinary', 'established_year' => '2008',
            ],
            'contact' => [
                'showroom_address' => 'House 12, Road 5, Banani, Dhaka 1213',
                'showroom_phone' => '+880 1711-000100', 'showroom_email' => 'hello@apexmotors.test',
                'opening_hours' => 'Sat-Thu 10:00 AM - 8:00 PM (Friday closed)', 'whatsapp_number' => '8801711000100',
            ],
            'social' => [
                'facebook_url' => 'https://facebook.com/apexmotors.bd', 'instagram_url' => 'https://instagram.com/apexmotors.bd',
                'youtube_url' => 'https://youtube.com/@apexmotorsbd',
            ],
            'commerce' => [
                'currency_symbol' => '৳', 'tax_percent' => '0', 'delivery_charge_dhaka' => '60', 'delivery_charge_outside' => '120',
                'free_delivery_threshold' => '5000', 'auto_approve_reviews' => '0', 'reviews_auto_approve' => '0',
                'low_stock_threshold' => '5', 'coupon_once_per_user' => '1',
            ],
            'payment' => [
                'payment_cod_enabled' => '1', 'payment_sslcommerz_enabled' => '0', 'payment_bkash_enabled' => '0',
                'payment_nagad_enabled' => '0', 'sslcommerz_sandbox' => '1',
            ],
            'service' => [
                'service_time_slots' => "09:00 - 11:00\n11:00 - 13:00\n14:00 - 16:00\n16:00 - 18:00",
                'service_slot_capacity' => '3', 'service_closed_days' => 'friday', 'service_booking_window_days' => '30',
                'test_ride_slots' => "10:00 AM - 12:00 PM\n12:00 PM - 02:00 PM\n02:00 PM - 04:00 PM\n04:00 PM - 06:00 PM",
                'invoice_company_name' => 'Apex Motors Ltd.',
                'invoice_company_address' => 'House 12, Road 5, Banani, Dhaka 1213, Bangladesh',
                'invoice_bin' => '001234567-0101',
                'invoice_footer_note' => 'Thank you for choosing Apex Motors. Genuine parts carry a 6-month replacement warranty.',
            ],
            'emi' => ['emi_default_rate' => '12', 'emi_max_tenure' => '48', 'emi_default_down_payment' => '20'],
        ];
        foreach ($groups as $group => $values) {
            // Never clobber values an admin has already changed.
            $existing = \App\Models\Setting::whereIn('key', array_keys($values))->pluck('key')->all();
            $svc->setMany(array_diff_key($values, array_flip($existing)), $group);
        }
    }
}
