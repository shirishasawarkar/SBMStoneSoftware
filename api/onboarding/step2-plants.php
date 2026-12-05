<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/auth.php';

applyCorsHeaders();
$user = requireAuth();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$companyId = $user['company_id'] ?? null;
if ($companyId === null) {
    jsonResponse(['success' => false, 'error' => 'Complete step 1 first'], 400);
}

$input = getJsonInput();
$plantName = trim((string)($input['plant_name'] ?? ''));
if ($plantName === '') {
    jsonResponse(['success' => false, 'error' => 'plant_name is required'], 422);
}

$pdo = getDbConnection();
$stmt = $pdo->prepare('INSERT INTO plants (company_id, name, location, created_at) VALUES (?, ?, ?, NOW())');
$stmt->execute([$companyId, $plantName, trim((string)($input['location'] ?? ''))]);

jsonResponse(['success' => true, 'plant_id' => (int)$pdo->lastInsertId(), 'next_step' => 3]);
