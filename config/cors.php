<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Mengatur origin frontend mana saja yang diizinkan mengakses REST API FlipPlay.
    | - Lokal: default '*' mengizinkan Live Server (127.0.0.1:5500), Vite (localhost:5173), dll.
    | - Production: isi variabel env CORS_ALLOWED_ORIGINS dengan domain frontend (misal *.vercel.app).
    | - supports_credentials wajib false untuk autentikasi JWT (token dikirim via header Authorization).
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '*'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
