<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CDN Configuration
    |--------------------------------------------------------------------------
    |
    | Configure CDN settings for serving static assets and API responses.
    |
    */

    'enabled' => env('CDN_ENABLED', false),

    'url' => env('CDN_URL', ''),

    'translations' => [
        'enabled' => env('CDN_TRANSLATIONS_ENABLED', false),
        'cache_ttl' => env('CDN_TRANSLATIONS_CACHE_TTL', 3600),
    ],

    'headers' => [
        'cache_control' => env('CDN_CACHE_CONTROL', 'public, max-age=3600'),
    ],
];

