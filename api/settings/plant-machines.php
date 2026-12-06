<?php
declare(strict_types=1);

require_once __DIR__ . '/../accounts/_helpers.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = getDB();
$user = requireAuth();
$plantId = resolvePlantId($pdo, $user);

if ($method === 'GET') {
    $stmt = $pdo->prepare(
        'SELECT id, plant_id, machine_name, machine_type, status
         FROM plant_machines
         WHERE plant_id = ?
         ORDER BY id ASC'
    );
    $stmt->execute([$plantId]);
    $machines = $stmt->fetchAll();

    jsonResponse([
        'success'  => true,
        'machines' => $machines,
        'data'     => $machines,
    ]);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
