<?php

return [
    'api' => [
        'base_url' => env('TTHIS_SHOP_API_BASE_URL', env('ALERTTHIS_API_BASE_URL', '')),
        'token' => env('TTHIS_SHOP_EXTERNAL_TOKEN', env('EXTERNAL_SYSTEM_TOKEN', '')),
        'timeout' => (int) env('TTHIS_SHOP_API_TIMEOUT', 15),
        'connect_timeout' => (int) env('TTHIS_SHOP_API_CONNECT_TIMEOUT', 3),
        'allowed_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('TTHIS_SHOP_API_ALLOWED_HOSTS', env('ALERTTHIS_API_ALLOWED_HOSTS', '')))))),
        'allowed_cidrs' => array_values(array_filter(array_map('trim', explode(',', (string) env('TTHIS_SHOP_API_ALLOWED_CIDRS', env('ALERTTHIS_API_ALLOWED_CIDRS', '')))))),
    ],
    'media' => [
        'disk' => env('TTHIS_SHOP_MEDIA_DISK', 'public'),
        'max_kilobytes' => (int) env('TTHIS_SHOP_PRODUCT_IMAGE_MAX_KB', 5120),
        'staging_ttl_hours' => (int) env('TTHIS_SHOP_MEDIA_STAGING_TTL_HOURS', 24),
    ],
    'slip' => [
        'max_kilobytes' => (int) env('TTHIS_SHOP_SLIP_MAX_KB', 10240),
    ],
    'internal' => [
        'token' => env('TTHIS_SHOP_MEDIA_TOKEN', env('EXTERNAL_SYSTEM_TOKEN', '')),
        'allowed_cidrs' => array_values(array_filter(array_map('trim', explode(',', (string) env('TTHIS_SHOP_MEDIA_ALLOWED_CIDRS', env('ALERTTHIS_API_ALLOWED_CIDRS', '')))))),
    ],
];
