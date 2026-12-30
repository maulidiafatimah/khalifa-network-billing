<?php

return [
    // The NBI has no built-in access control. Keep it on the same host.
    'url' => env('GENIEACS_URL', 'http://127.0.0.1:7557'),
    'recent_minutes' => 15,
    'allowed_nbi_url' => env('GENIEACS_ALLOWED_NBI_URL', ''),
    'nbi_auth' => env('GENIEACS_NBI_AUTH', 'none'),
    'nbi_username' => env('GENIEACS_NBI_USERNAME', ''),
    'nbi_password' => env('GENIEACS_NBI_PASSWORD', ''),
    'nbi_token' => env('GENIEACS_NBI_TOKEN', ''),
];
