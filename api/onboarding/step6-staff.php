<?php
declare(strict_types=1);

require_once __DIR__ . '/../middleware/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user  = requireOwner();
$pdo   = getDB();
$bizId = (int)$user['business_id'];
$input = getJsonInput();

$plantStmt = $pdo->prepare('SELECT id FROM plants WHERE business_id = ? ORDER BY id ASC LIMIT 1');
$plantStmt->execute([$bizId]);
$plant = $plantStmt->fetch();
if (!$plant) {
    jsonResponse(['success' => false, 'error' => 'Please complete Step 2 (Plant Setup) first.'], 422);
}
$plantId = (int)$plant['id'];

$staffList = is_array($input['staff'] ?? null) ? $input['staff'] : [];

try {
    $pdo->beginTransaction();

    $checkMobile = $pdo->prepare('SELECT id FROM users WHERE mobile = ? LIMIT 1');
    $insUser = $pdo->prepare('
        INSERT INTO users (business_id, plant_id, role_id, full_name, mobile, email, password_hash, is_active)
        VALUES (?, ?, ?, ?, ?, NULL, ?, 1)
    ');

    foreach ($staffList as $row) {
        $fullName = trim((string)($row['full_name'] ?? ''));
        $mobile   = preg_replace('/\D+/', '', (string)($row['mobile'] ?? ''));
        $password = (string)($row['password'] ?? '');
        $roleId   = (int)($row['role_id'] ?? 3);

        if ($fullName === '' || strlen($mobile) < 10) {
            continue;
        }
        if ($roleId < 1 || $roleId > 5) {
            $roleId = 3;
        }

        $checkMobile->execute([$mobile]);
        if ($checkMobile->fetch()) {
            continue; // Skip already-registered mobile
        }

        if (strlen($password) < 6) {
            $pdo->rollBack();
            jsonResponse([
                'success' => false,
                'error'   => "Temporary password for {$fullName} must be at least 6 characters.",
            ], 422);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insUser->execute([$bizId, $plantId, $roleId, $fullName, $mobile, $hash]);
    }

    $pdo->prepare('UPDATE businesses SET onboarding_step = 6, onboarding_completed = 1 WHERE id = ?')->execute([$bizId]);
    $pdo->commit();

    jsonResponse([
        'success'              => true,
        'message'              => 'Onboarding completed! Redirecting to dashboard.',
        'onboarding_completed' => 1,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Failed to complete onboarding: ' . $e->getMessage()], 500);
}
