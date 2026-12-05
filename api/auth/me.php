<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requireAuth();
$user['id']                   = (int)$user['id'];
$user['business_id']          = (int)$user['business_id'];
$user['plant_id']             = $user['plant_id'] !== null ? (int)$user['plant_id'] : null;
$user['role_id']              = (int)$user['role_id'];
$user['onboarding_step']      = (int)$user['onboarding_step'];
$user['onboarding_completed'] = (int)$user['onboarding_completed'];

jsonResponse([
    'success' => true,
    'user'    => $user,
]);
