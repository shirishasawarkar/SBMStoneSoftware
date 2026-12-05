<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$input = getJsonInput();
$businessName = trim((string)($input['business_name'] ?? ''));
$fullName     = trim((string)($input['full_name'] ?? ''));
$mobile       = preg_replace('/\D+/', '', (string)($input['mobile'] ?? ''));
$email        = trim((string)($input['email'] ?? ''));
$password     = (string)($input['password'] ?? '');

if ($businessName === '' || $fullName === '' || strlen($mobile) < 10 || strlen($password) < 6) {
    jsonResponse([
        'success' => false,
        'error'   => 'Business name, full name, 10-digit mobile, and password (min 6 chars) are required.',
    ], 422);
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'error' => 'Invalid email address format.'], 422);
}

$pdo = getDB();

// Check duplicate mobile
$check = $pdo->prepare('SELECT id FROM users WHERE mobile = ? LIMIT 1');
$check->execute([$mobile]);
if ($check->fetch()) {
    jsonResponse(['success' => false, 'error' => 'A user with this mobile number already exists.'], 409);
}

try {
    $pdo->beginTransaction();

    $bizStmt = $pdo->prepare('
        INSERT INTO businesses (legal_name, trade_name, phone, email, onboarding_step, onboarding_completed)
        VALUES (?, ?, ?, ?, 1, 0)
    ');
    $bizStmt->execute([
        $businessName,
        $businessName,
        $mobile,
        $email !== '' ? $email : null,
    ]);
    $businessId = (int)$pdo->lastInsertId();

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $userStmt = $pdo->prepare('
        INSERT INTO users (business_id, plant_id, role_id, full_name, mobile, email, password_hash, is_active)
        VALUES (?, NULL, 1, ?, ?, ?, ?, 1)
    ');
    $userStmt->execute([
        $businessId,
        $fullName,
        $mobile,
        $email !== '' ? $email : null,
        $hash,
    ]);
    $userId = (int)$pdo->lastInsertId();

    $pdo->commit();

    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;

    jsonResponse([
        'success' => true,
        'message' => 'Owner account and business created.',
        'user'    => [
            'id'                   => $userId,
            'business_id'          => $businessId,
            'role_id'              => 1,
            'role_name'            => 'Super Admin (Owner)',
            'full_name'            => $fullName,
            'mobile'               => $mobile,
            'email'                => $email !== '' ? $email : null,
            'onboarding_step'      => 1,
            'onboarding_completed' => 0,
        ],
    ], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Registration failed: ' . $e->getMessage()], 500);
}
