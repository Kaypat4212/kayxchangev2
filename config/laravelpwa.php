<?php
return [
    'name' => 'Kay Xchange',
    'manifest' => [
        'name' => env('APP_NAME', 'Kay Xchange'),
        'short_name' => 'KayXchange',
        'start_url' => '/',
        'display' => 'standalone',
        'theme_color' => '#000000',
        'background_color' => '#ffffff',
        'icons' => [
            [
                'src' => '/Assests/pwa-icon-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
            ],
            [
                'src' => '/Assests/pwa-icon-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
            ],
        ],
    ],
];
