<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$input      = getJsonInput();
$identifier = trim((string)($input['mobile'] ?? $input['identifier'] ?? ''));
$password   = (string)($input['password'] ?? '');

if ($identifier === '' || $password === '') {
    jsonResponse(['success' => false, 'error' => 'Mobile/Email and password are required.'], 422);
}

$cleanMobile = preg_replace('/\D+/', '', $identifier);
$pdo = getDB();

$stmt = $pdo->prepare('
    SELECT u.id, u.business_id, u.plant_id, u.role_id, u.full_name, u.mobile, u.email, u.password_hash, u.is_active,
           r.role_name, b.onboarding_step, b.onboarding_completed, b.legal_name, b.trade_name
    FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    INNER JOIN businesses b ON b.id = u.business_id
    WHERE (u.mobile = ? OR u.email = ?)
    LIMIT 1
');
$stmt->execute([$cleanMobile !== '' ? $cleanMobile : $identifier, $identifier]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    jsonResponse(['success' => false, 'error' => 'Invalid credentials.'], 401);
}

if ((int)$user['is_active'] !== 1) {
    jsonResponse(['success' => false, 'error' => 'Your account is deactivated. Contact the owner.'], 403);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];

unset($user['password_hash']);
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
