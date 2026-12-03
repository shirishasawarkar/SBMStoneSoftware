<?php

declare(strict_types=1);

/**
 * XAMPP htdocs compatibility shim so http://localhost/SBM/api/*
 * delegates cleanly to backend/public/index.php without duplicating logic.
 */
define('SBM_API_BASE_PREFIX', '/SBM/api');
require __DIR__ . '/../backend/public/index.php';
