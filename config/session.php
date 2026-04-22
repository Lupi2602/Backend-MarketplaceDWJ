<?php

return [
    'driver' => env('SESSION_DRIVER', 'file'),
    
    'lifetime' => 120,
    
    'expire_on_close' => false,
    
    'encrypt' => false,
    
    'files' => storage_path('framework/sessions'),
    
    'connection' => env('SESSION_CONNECTION'),
    
    'table' => 'sessions',
    
    'store' => env('SESSION_STORE'),
    
    'lottery' => [2, 100],
    
    'cookie' => env('SESSION_COOKIE', 'laravel_session'),  // ← Ganti nama cookie
    
    'path' => '/',
    
    'domain' => null,  // ← HARUS null, bukan env()
    
    'secure' => env('SESSION_SECURE_COOKIE', false),
    
    'http_only' => true,
    
    'same_site' => 'lax',  // ← HARUS 'lax', bukan env()
    
    'partitioned' => false,
];