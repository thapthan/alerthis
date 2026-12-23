<?php

return [
    'api' => [
        'base_url' => env('ALERTTHIS_API_BASE_URL', ''),
        'service_path' => env('ALERTTHIS_API_SERVICE_PATH', '/service-status/{token}'),
        'timeout' => (int) env('ALERTTHIS_API_TIMEOUT', 15),
        'connect_timeout' => (int) env('ALERTTHIS_API_CONNECT_TIMEOUT', 2),
        'allowed_hosts' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ALERTTHIS_API_ALLOWED_HOSTS', ''))
        ))),
        'allowed_cidrs' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ALERTTHIS_API_ALLOWED_CIDRS', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,127.0.0.0/8'))
        ))),
    ],

    'encryption' => [
        'key' => env('ENCRYPT_KEY'),
        'cipher' => env('ALERTTHIS_ENCRYPT_CIPHER', 'AES-256-CBC'),
    ],

    'routing' => [
        'token_min_length' => (int) env('ALERTTHIS_TOKEN_MIN_LENGTH', 16),
        'token_max_length' => (int) env('ALERTTHIS_TOKEN_MAX_LENGTH', 160),
    ],
];
