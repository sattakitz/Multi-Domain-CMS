<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    | เปิดรองรับการเรียกใช้งาน RESTful API จากเว็บ Front-end ของแต่ละโดเมน
    | (React, Vue, Angular, Next.js, Nuxt ฯลฯ)
    */
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_filter(explode(',', env('CORS_ALLOWED_ORIGINS', '*'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Content-Type',
        'X-Requested-With',
        'Authorization',
        'Accept',
        'Origin',
        'X-Domain-Key',
        'X-Domain-Code',
        'X-Domain-Host',
    ],

    'exposed_headers' => ['X-Cache-Status', 'X-Domain-Code'],

    'max_age' => 86400,

    'supports_credentials' => false,
];
