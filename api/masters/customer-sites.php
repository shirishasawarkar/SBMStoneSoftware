<?php
declare(strict_types=1);

require_once __DIR__ . '/../accounts/_helpers.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('masters', 'view');
    $plantId = resolvePlantId($pdo, $user);
    $customerId = (int) ($_GET['customer_id'] ?? 0);
    if ($customerId <= 0) {
        jsonResponse(['success' => false, 'error' => 'customer_id is required.'], 422);
    }

    $chk = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND plant_id = ? LIMIT 1');
    $chk->execute([$customerId, $plantId]);
    if (!$chk->fetch()) {
        jsonResponse(['success' => false, 'error' => 'Customer not found.'], 404);
    }

    $stmt = $pdo->prepare('
        SELECT id, customer_id, site_name, site_address, distance_km, contact_name, contact_mobile
        FROM customer_sites
        WHERE customer_id = ? AND is_active = 1
        ORDER BY id ASC
    ');
    $stmt->execute([$customerId]);
    jsonResponse(['success' => true, 'sites' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $user = requirePermission('masters', 'create');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $customerId = (int) ($input['customer_id'] ?? 0);
    $siteName = trim((string) ($input['site_name'] ?? ''));
    $siteAddr = trim((string) ($input['site_address'] ?? $input['address'] ?? '')) ?: null;
    $distKm = max(0.0, (float) ($input['distance_km'] ?? 0));
    $contactName = trim((string) ($input['contact_name'] ?? $input['site_contact'] ?? '')) ?: null;
    $contactMob = preg_replace('/\D+/', '', (string) ($input['contact_mobile'] ?? '')) ?: null;

    if ($customerId <= 0 || $siteName === '') {
        jsonResponse(['success' => false, 'error' => 'customer_id and site_name are required.'], 422);
    }

    $chk = $pdo->prepare('SELECT id FROM customers WHERE id = ? AND plant_id = ? LIMIT 1');
    $chk->execute([$customerId, $plantId]);
    if (!$chk->fetch()) {
        jsonResponse(['success' => false, 'error' => 'Customer not found.'], 404);
    }

    $ins = $pdo->prepare('
        INSERT INTO customer_sites (customer_id, site_name, site_address, distance_km, contact_name, contact_mobile, is_active)
        VALUES (?, ?, ?, ?, ?, ?, 1)
    ');
    $ins->execute([$customerId, $siteName, $siteAddr, $distKm, $contactName, $contactMob]);

    jsonResponse([
        'success' => true,
        'site_id' => (int) $pdo->lastInsertId(),
        'message' => 'Delivery site added.',
    ], 201);
}

if ($method === 'PUT') {
    $user = requirePermission('masters', 'edit');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();

    $id = (int) ($input['id'] ?? 0);
    $siteName = trim((string) ($input['site_name'] ?? ''));
    if ($id <= 0 || $siteName === '') {
        jsonResponse(['success' => false, 'error' => 'Site id and site_name are required.'], 422);
    }

    $upd = $pdo->prepare('
        UPDATE customer_sites cs
        INNER JOIN customers c ON c.id = cs.customer_id
        SET cs.site_name = ?, cs.site_address = ?, cs.distance_km = ?, cs.contact_name = ?, cs.contact_mobile = ?
        WHERE cs.id = ? AND c.plant_id = ?
    ');
    $upd->execute([
        $siteName,
        trim((string) ($input['site_address'] ?? '')) ?: null,
        max(0.0, (float) ($input['distance_km'] ?? 0)),
        trim((string) ($input['contact_name'] ?? '')) ?: null,
        preg_replace('/\D+/', '', (string) ($input['contact_mobile'] ?? '')) ?: null,
        $id,
        $plantId,
    ]);

    jsonResponse(['success' => true, 'message' => 'Delivery site updated.']);
}

if ($method === 'DELETE') {
    $user = requirePermission('masters', 'delete');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Site id is required.'], 422);
    }

    $del = $pdo->prepare('
        UPDATE customer_sites cs
        INNER JOIN customers c ON c.id = cs.customer_id
        SET cs.is_active = 0
        WHERE cs.id = ? AND c.plant_id = ?
    ');
    $del->execute([$id, $plantId]);
    jsonResponse(['success' => true, 'message' => 'Delivery site removed.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
