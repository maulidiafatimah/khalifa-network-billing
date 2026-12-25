<?php
return [
    'audit' => [
        'driver' => 'daily',
        'path' => storage_path('logs/khalifa-audit.log'),
        'level' => 'info',
        'days' => 90,
        'permission' => 0600,
        'locking' => true,
    ],
];
