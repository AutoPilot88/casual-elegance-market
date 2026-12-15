<?php

return [
    'name' => env('APP_NAME', 'Casual Elegance'),
    'currency' => env('SHOP_CURRENCY', 'TMT'),

    'telegram' => [
        // recipients (chat ids) are managed in the admin: Настройки → Telegram
        'token' => env('TELEGRAM_BOT_TOKEN'),
    ],

    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
