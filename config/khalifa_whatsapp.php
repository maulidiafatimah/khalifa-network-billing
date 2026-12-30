<?php

return [
    'token' => env('WA_GATEWAY_TOKEN', ''),
    'url' => env('WA_GATEWAY_URL', ''), // Internal service URL; empty uses localhost.
    'port' => (int) env('WA_GATEWAY_PORT', 3210),
    'test_mode' => (env('WA_TEST_MODE', true) !== false && strtolower((string) env('WA_TEST_MODE', true)) !== 'false'),
    'test_phone' => (string) env('WA_TEST_PHONE', ''),
];
