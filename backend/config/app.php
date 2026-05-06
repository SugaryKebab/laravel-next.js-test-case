<?php

return [
    'name' => env('APP_NAME', 'EticaretAPI'),
    'env'  => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url'  => env('APP_URL', 'http://localhost'),
    'timezone' => 'UTC',
    'locale' => 'tr',
    'fallback_locale' => 'en',
    'faker_locale' => 'tr_TR',
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => [],
    'maintenance' => [
        'driver' => 'file',
    ],
];
