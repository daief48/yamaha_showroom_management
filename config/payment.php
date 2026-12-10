<?php

return [
    'currency' => 'BDT',

    'sslcommerz' => [
        'store_id' => env('SSLCOMMERZ_STORE_ID'),
        'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
        'sandbox' => (bool) env('SSLCOMMERZ_SANDBOX', true),
        'sandbox_url' => 'https://sandbox.sslcommerz.com',
        'live_url' => 'https://securepay.sslcommerz.com',
        'init_path' => '/gwprocess/v4/api.php',
        'validation_path' => '/validator/api/validationserverAPI.php',
        'timeout' => 20,
    ],

    /** payment method value => gateway driver (all online methods go through SSLCommerz). */
    'methods' => [
        'sslcommerz' => ['driver' => 'sslcommerz', 'multi_card_name' => null, 'label' => 'Card / Net Banking (SSLCommerz)'],
        'bkash' => ['driver' => 'sslcommerz', 'multi_card_name' => 'bkash', 'label' => 'bKash'],
        'nagad' => ['driver' => 'sslcommerz', 'multi_card_name' => 'nagad', 'label' => 'Nagad'],
    ],
];
