<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Payment Gateway Driver
    |--------------------------------------------------------------------------
    | Supported: "midtrans", "manual"
    */
    'default' => env('PAYMENT_GATEWAY', 'manual'),

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY', ''),
        'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
        'is_sanitized' => true,
        'is_3ds' => true,
    ],

    'bank_accounts' => [
        [
            'bank' => 'BCA',
            'account_number' => '8028621673',
            'account_name' => 'PT PUSATKOS INDONESIA',
        ],
        [
            'bank' => 'Mandiri',
            'account_number' => '1370019283741',
            'account_name' => 'PT PUSATKOS INDONESIA',
        ],
    ],
];
