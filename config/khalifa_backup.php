<?php
return [
    // Set true only after all web/worker replicas run this patch and migration.
    // Database sessions, one MySQL primary and persistent private storage required.
    'allow_restore' => (bool) env('KHALIFA_ALLOW_WEB_RESTORE', false),
];
