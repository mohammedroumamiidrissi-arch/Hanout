<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Locked down: in production we only allow the configured APP_URL (and an
    | optional APP_FRONTEND_URL if the SPA is hosted on a separate domain).
    | In dev, we additionally allow any localhost / 127.0.0.1 origin so Vite
    | hot-reload and curl/PowerShell tests work.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter([
        env('APP_URL'),
        env('APP_FRONTEND_URL'),
    ])),

    // Permissive only outside production: any localhost port, any 127.0.0.1 port.
    'allowed_origins_patterns' => env('APP_ENV') === 'production'
        ? []
        : ['#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#'],

    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'Authorization', 'Accept', 'Origin'],

    'exposed_headers' => [],

    'max_age' => 86400,

    // Bearer-token auth doesn't need cross-origin cookies.
    'supports_credentials' => false,

];
