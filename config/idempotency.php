<?php

return [
    'header' => 'Idempotency-Key',
    'ttl_seconds' => 86400,
    'lock_seconds' => 10,
    'methods' => ['POST', 'PUT', 'PATCH'],
    'cache_prefix' => 'idempotency:',
];
