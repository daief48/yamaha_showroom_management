<?php

/*
 * Canonical settings keys + defaults. setting($key) falls back to these when nothing is stored.
 * Field types: text, textarea, number, email, url, bool, image, secret, days.
 */
return [
    'general' => ['label' => 'General', 'icon' => 'globe', 'fields' => [
        'site_name' => ['label' => 'Site name', 'type' => 'text', 'default' => 'Apex Motors', 'rules' => 'required|string|max:100'],
        'site_tagline' => ['label' => 'Tagline', 'type' => 'text', 'default' => 'Ride the extraordinary', 'rules' => 'nullable|string|max:160'],
        'established_year' => ['label' => 'Established year', 'type' => 'number', 'default' => '2008', 'rules' => 'nullable|integer|min:1900|max:2100'],
        'site_logo' => ['label' => 'Logo', 'type' => 'image', 'default' => 'images/logo.png'],
        'site_favicon' => ['label' => 'Favicon', 'type' => 'image', 'default' => 'images/logo-icon.png'],
    ]],
    'contact' => ['label' => 'Contact', 'icon' => 'map-pin', 'fields' => [
        'showroom_address' => ['label' => 'Showroom address', 'type' => 'textarea', 'default' => 'House 12, Road 5, Banani, Dhaka 1213', 'rules' => 'nullable|string|max:500'],
        'showroom_phone' => ['label' => 'Phone', 'type' => 'text', 'default' => '+880 1700-000000', 'rules' => 'nullable|string|max:40'],
        'showroom_email' => ['label' => 'Email', 'type' => 'email', 'default' => 'hello@apexmotors.test', 'rules' => 'nullable|email|max:150'],
        'opening_hours' => ['label' => 'Opening hours', 'type' => 'text', 'default' => 'Sat-Thu 10:00 - 20:00', 'rules' => 'nullable|string|max:200'],
        'map_embed_url' => ['label' => 'Map embed URL', 'type' => 'url', 'default' => null, 'hint' => 'The src URL of a Google Maps embed.', 'rules' => 'nullable|url|max:1000'],
        'whatsapp_number' => ['label' => 'WhatsApp number', 'type' => 'text', 'default' => null, 'hint' => 'International format, digits only.', 'rules' => 'nullable|string|max:20'],
    ]],
    'social' => ['label' => 'Social', 'icon' => 'share-2', 'fields' => [
        'facebook_url' => ['label' => 'Facebook', 'type' => 'url', 'default' => null, 'rules' => 'nullable|url|max:255'],
        'instagram_url' => ['label' => 'Instagram', 'type' => 'url', 'default' => null, 'rules' => 'nullable|url|max:255'],
        'youtube_url' => ['label' => 'YouTube', 'type' => 'url', 'default' => null, 'rules' => 'nullable|url|max:255'],
        'twitter_url' => ['label' => 'X / Twitter', 'type' => 'url', 'default' => null, 'rules' => 'nullable|url|max:255'],
    ]],
    'commerce' => ['label' => 'Commerce', 'icon' => 'shopping-bag', 'fields' => [
        'currency_symbol' => ['label' => 'Currency symbol', 'type' => 'text', 'default' => '৳', 'rules' => 'required|string|max:5'],
        'tax_percent' => ['label' => 'Tax / VAT %', 'type' => 'number', 'default' => '0', 'step' => '0.01', 'rules' => 'required|numeric|min:0|max:100'],
        'delivery_charge_dhaka' => ['label' => 'Delivery charge - Dhaka', 'type' => 'number', 'default' => '60', 'step' => '0.01', 'rules' => 'required|numeric|min:0'],
        'delivery_charge_outside' => ['label' => 'Delivery charge - outside Dhaka', 'type' => 'number', 'default' => '120', 'step' => '0.01', 'rules' => 'required|numeric|min:0'],
        'free_delivery_threshold' => ['label' => 'Free delivery threshold', 'type' => 'number', 'default' => '0', 'step' => '0.01', 'hint' => '0 disables free delivery.', 'rules' => 'required|numeric|min:0'],
        'auto_approve_reviews' => ['label' => 'Auto-approve reviews', 'type' => 'bool', 'default' => '0'],
        'coupon_once_per_user' => ['label' => 'Coupons once per customer', 'type' => 'bool', 'default' => '1'],
        'low_stock_threshold' => ['label' => 'Default low-stock threshold', 'type' => 'number', 'default' => '5', 'rules' => 'required|integer|min:0|max:100000'],
    ]],
    'payment' => ['label' => 'Payment', 'icon' => 'credit-card', 'fields' => [
        'payment_cod_enabled' => ['label' => 'Cash on delivery', 'type' => 'bool', 'default' => '1'],
        'payment_sslcommerz_enabled' => ['label' => 'SSLCommerz (cards / banking)', 'type' => 'bool', 'default' => '1'],
        'payment_bkash_enabled' => ['label' => 'bKash', 'type' => 'bool', 'default' => '1'],
        'payment_nagad_enabled' => ['label' => 'Nagad', 'type' => 'bool', 'default' => '1'],
        'sslcommerz_store_id' => ['label' => 'SSLCommerz store ID', 'type' => 'text', 'default' => null, 'rules' => 'nullable|string|max:100'],
        'sslcommerz_store_password' => ['label' => 'SSLCommerz store password', 'type' => 'secret', 'default' => null, 'hint' => 'Stored encrypted and never shown. Leave blank to keep the current value.', 'rules' => 'nullable|string|max:200'],
        'sslcommerz_sandbox' => ['label' => 'Sandbox mode', 'type' => 'bool', 'default' => '1'],
    ]],
    'service' => ['label' => 'Service & Invoice', 'icon' => 'wrench', 'fields' => [
        'service_time_slots' => ['label' => 'Service time slots', 'type' => 'textarea', 'default' => "09:00 - 11:00\n11:00 - 13:00\n14:00 - 16:00\n16:00 - 18:00", 'hint' => 'One slot per line.', 'rules' => 'nullable|string|max:1000'],
        'service_slot_capacity' => ['label' => 'Bookings per slot', 'type' => 'number', 'default' => '3', 'rules' => 'required|integer|min:1|max:1000'],
        'service_booking_window_days' => ['label' => 'Booking window (days ahead)', 'type' => 'number', 'default' => '30', 'rules' => 'nullable|integer|min:1|max:365'],
        'service_cc_bands' => ['label' => 'Engine-size surcharge bands (JSON)', 'type' => 'textarea', 'default' => '[{"max":150,"surcharge":500},{"max":400,"surcharge":1200},{"max":700,"surcharge":2500},{"max":null,"surcharge":4500}]', 'hint' => 'JSON: [{"max":150,"surcharge":500}, ...]', 'rules' => 'nullable|json|max:1000'],
        'test_ride_slots' => ['label' => 'Test ride time slots', 'type' => 'textarea', 'default' => "10:00 AM - 12:00 PM
12:00 PM - 02:00 PM
02:00 PM - 04:00 PM
04:00 PM - 06:00 PM", 'hint' => 'One slot per line.', 'rules' => 'nullable|string|max:1000'],
        'service_closed_days' => ['label' => 'Closed days', 'type' => 'days', 'default' => 'friday'],
        'invoice_company_name' => ['label' => 'Invoice company name', 'type' => 'text', 'default' => 'Apex Motors Ltd.', 'rules' => 'nullable|string|max:150'],
        'invoice_company_address' => ['label' => 'Invoice address', 'type' => 'textarea', 'default' => null, 'rules' => 'nullable|string|max:500'],
        'invoice_bin' => ['label' => 'BIN / VAT no.', 'type' => 'text', 'default' => null, 'rules' => 'nullable|string|max:60'],
        'invoice_footer_note' => ['label' => 'Invoice footer note', 'type' => 'textarea', 'default' => 'Thank you for choosing Apex Motors.', 'rules' => 'nullable|string|max:500'],
    ]],
    'emi' => ['label' => 'EMI', 'icon' => 'calculator', 'fields' => [
        'emi_default_rate' => ['label' => 'Default annual interest rate %', 'type' => 'number', 'default' => '12', 'step' => '0.01', 'rules' => 'required|numeric|min:0|max:100'],
        'emi_max_tenure' => ['label' => 'Maximum tenure (months)', 'type' => 'number', 'default' => '48', 'rules' => 'required|integer|min:1|max:120'],
        'emi_default_down_payment' => ['label' => 'Default down payment %', 'type' => 'number', 'default' => '20', 'step' => '0.01', 'rules' => 'required|numeric|min:0|max:100'],
    ]],
];
