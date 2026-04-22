<?php

return [
    'paths' => [
        'api/*',                   // semua API
        'login',                   // untuk sanctum login
        'logout',
        'register',
        'sanctum/csrf-cookie',     // wajib untuk sanctum
        'produk',
        'produk/*',
        'profile',
        'profile/*',
        'about',
        'about/*',
        'team',
        'team/*',
    ],


    'allowed_methods' => ['*'],

    'allowed_origins' => ['http://localhost:5173'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];