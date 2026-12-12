<?php

return [
    'site_url' => env('APP_URL', 'http://localhost/geonova'),
    'demo_mode' => (bool) env('GEOSIGAP_DEMO_MODE', false),
    'cache_ttl_seconds' => (int) env('GEOSIGAP_CACHE_TTL', 180),

    'magma' => [
        'base_url' => env('MAGMA_BASE_URL', 'https://vsi.esdm.go.id/data'),
        'app_id' => env('MAGMA_APP_ID', ''),
        'secret_key' => env('MAGMA_SECRET_KEY', ''),
        'timeout_seconds' => (int) env('MAGMA_TIMEOUT', 6),
        'endpoints' => [
            'volcano' => '/api/v2/volcano/list',
            'volcano_status' => '/api/v2/volcano/list/status',
            'var' => '/api/v2/volcano/var',
            'ven' => '/api/v2/volcano/ven?page=1',
            'vona' => '/api/v2/volcano/vona',
            'earthquake' => '/api/v2/earthquake-tsunami',
            'ground_movement' => '/api/v2/ground-movement',
            'tsunami' => '/api/v2/earthquake-tsunami',
            'my_location' => '/api/public/geohazard/my-location',
        ],
    ],

    'whatsapp' => [
        'provider' => env('WA_PROVIDER', 'fonnte'),
        'api_token' => env('FONNTE_TOKEN', ''),
    ],

    'email' => [
        'smtp_host' => env('MAIL_HOST', 'smtp.gmail.com'),
        'smtp_port' => (int) env('MAIL_PORT', 587),
        'smtp_user' => env('MAIL_USERNAME', ''),
        'smtp_pass' => env('MAIL_PASSWORD', ''),
        'from_name' => env('MAIL_FROM_NAME', 'GEO-SIGAP AI · PVMBG'),
    ],
];
