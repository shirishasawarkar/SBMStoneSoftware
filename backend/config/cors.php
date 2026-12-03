<?php

declare(strict_types=1);

$rawOrigins = (string) ($_ENV['CORS_ALLOWED_ORIGINS'] ?? '');
$origins = array_values(array_filter(array_map('trim', explode(',', $rawOrigins))));

return [
    'allowed_origins' => $origins,
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_headers' => ['Content-Type', 'X-CSRF-Token', 'X-Company-Id', 'X-Plant-Id', 'Idempotency-Key'],
    'allow_credentials' => true,
    'max_age' => 600,
];
