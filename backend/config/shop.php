<?php

return [
    'name' => env('APP_NAME', 'Casual Elegance'),
    'currency' => env('SHOP_CURRENCY', 'TMT'),

    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        // comma-separated list of chat ids
        'chat_ids' => array_filter(array_map('trim', explode(',', (string) env('TELEGRAM_CHAT_ID', '')))),
    ],

    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
