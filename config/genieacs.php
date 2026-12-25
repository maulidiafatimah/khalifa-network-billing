<?php

return [
    // The NBI has no built-in access control. Keep it on the same host.
    'url' => env('GENIEACS_URL', 'http://127.0.0.1:7557'),
    'recent_minutes' => 15,
];
