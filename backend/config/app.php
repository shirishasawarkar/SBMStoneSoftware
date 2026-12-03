<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'SBM Stone ERP',
    'env' => $_ENV['APP_ENV'] ?? 'local',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOLEAN),
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Asia/Kolkata',
    'url' => (string) ($_ENV['APP_URL'] ?? ''),
    'session' => [
        'name' => $_ENV['SESSION_NAME'] ?? 'sbm_stone_session',
        'lifetime' => (int) ($_ENV['SESSION_LIFETIME_SECONDS'] ?? 28800),
        'secure' => filter_var($_ENV['SESSION_COOKIE_SECURE'] ?? 'false', FILTER_VALIDATE_BOOLEAN),
        'samesite' => $_ENV['SESSION_COOKIE_SAMESITE'] ?? 'Lax',
    ],
];
