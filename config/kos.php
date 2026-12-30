<?php

return [
    'name' => env('APP_NAME', 'KosKu'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),

    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'log'), // log | waha | wablas | n8n
    ],

    'payment' => [
        'driver' => env('PAYMENT_GATEWAY', 'fake'), // fake | midtrans | tripai | xendit
    ],

    'survey' => [
        'slots' => [
            '09:00',
            '11:00',
            '13:00',
            '15:00',
            '17:00',
        ],
    ],
];