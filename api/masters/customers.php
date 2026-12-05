<?php
declare(strict_types=1);

require_once __DIR__ . '/../accounts/_helpers.php';
require_once __DIR__ . '/../helpers/upload.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = getDB();

if ($method === 'GET') {
    $user = requirePermission('masters', 'view');
    $plantId = resolvePlantId($pdo, $user);

    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? AND plant_id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$id, $plantId]);
        $cust = $stmt->fetch();
        if (!$cust) {
            jsonResponse(['success' => false, 'error' => 'Customer not found.'], 404);
        }
        $sStmt = $pdo->prepare('
            SELECT id, site_name, site_address AS address, site_address, distance_km,
                   contact_name AS site_contact, contact_name, contact_mobile
            FROM customer_sites
            WHERE customer_id = ? AND is_active = 1
            ORDER BY id ASC
        ');
        $sStmt->execute([$id]);
        $cust['delivery_sites'] = $sStmt->fetchAll();
        jsonResponse(['success' => true, 'customer' => $cust]);
    }

    $q = trim((string) ($_GET['q'] ?? ''));
    $sql = '
        SELECT c.*,
               (SELECT COUNT(*) FROM customer_sites s WHERE s.customer_id = c.id AND s.is_active = 1) AS sites_count
        FROM customers c
        WHERE c.plant_id = ? AND c.is_active = 1
    ';
    $params = [$plantId];
    if ($q !== '') {
        $sql .= ' AND (c.customer_name LIKE ? OR c.mobile LIKE ? OR c.gstin LIKE ?)';
        $like = "%{$q}%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY c.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $customers = $stmt->fetchAll();

    jsonResponse([
        'success'   => true,
        'customers' => $customers,
    ]);
}

if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isMultipart = stripos($contentType, 'multipart/form-data') !== false;
    $input = $isMultipart ? $_POST : getJsonInput();
    $overrideMethod = strtoupper(trim((string) ($input['_method'] ?? 'POST')));

    if ($overrideMethod === 'PUT') {
        $user = requirePermission('masters', 'edit');
        $plantId = resolvePlantId($pdo, $user);
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['success' => false, 'error' => 'Customer id is required.'], 422);
        }
        $existingStmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? AND plant_id = ? AND is_active = 1 LIMIT 1');
        $existingStmt->execute([$id, $plantId]);
        $existing = $existingStmt->fetch();
        if (!$existing) {
            jsonResponse(['success' => false, 'error' => 'Customer not found.'], 404);
        }
    } else {
        $user = requirePermission('masters', 'create');
        $plantId = resolvePlantId($pdo, $user);
        $id = 0;
        $existing = null;
    }

    $customerName = trim((string) ($input['customer_name'] ?? ''));
    $contactPerson = trim((string) ($input['contact_person'] ?? '')) ?: null;
    $mobile = preg_replace('/\D+/', '', (string) ($input['mobile'] ?? '')) ?? '';
    $whatsappNumber = preg_replace('/\D+/', '', (string) ($input['whatsapp_number'] ?? '')) ?? '';
    if ($whatsappNumber === '') {
        $whatsappNumber = $mobile;
    }
    $whatsappOptIn = filter_var($input['whatsapp_opt_in'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    $email = trim((string) ($input['email'] ?? '')) ?: null;
    $gstin = strtoupper(trim((string) ($input['gstin'] ?? ''))) ?: null;
    $pan = strtoupper(trim((string) ($input['pan'] ?? ''))) ?: null;
    $billingAddress = trim((string) ($input['billing_address'] ?? '')) ?: null;
    $creditLimit = max(0.0, (float) ($input['credit_limit'] ?? 0));
    $paymentTerms = trim((string) ($input['payment_terms'] ?? '15 Days')) ?: '15 Days';
    $creditDays = match ($paymentTerms) {
        'Cash'    => 0,
        '7 Days'  => 7,
        '30 Days' => 30,
        default   => 15,
    };
    $openingBalance = round((float) ($input['opening_balance'] ?? 0), 2);
    $openingType = strtoupper(trim((string) ($input['opening_type'] ?? 'DUE')));

    if ($customerName === '' || strlen($mobile) < 10) {
        jsonResponse(['success' => false, 'error' => 'Customer name and 10-digit mobile number are required.'], 422);
    }
    if ($gstin !== null && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $gstin)) {
        jsonResponse(['success' => false, 'error' => 'Invalid 15-character GSTIN format.'], 422);
    }
    if ($pan !== null && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
        jsonResponse(['success' => false, 'error' => 'Invalid 10-character PAN format.'], 422);
    }
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'error' => 'Invalid email format.'], 422);
    }

    $rawSites = $input['sites'] ?? $input['delivery_sites'] ?? [];
    if (is_string($rawSites)) {
        $decodedSites = json_decode($rawSites, true);
        $sites = is_array($decodedSites) ? $decodedSites : [];
    } else {
        $sites = is_array($rawSites) ? $rawSites : [];
    }

    $uploadedPhoto = handleOptionalImageUpload('photo', 'customers');
    $removePhoto = filter_var($input['remove_photo'] ?? false, FILTER_VALIDATE_BOOLEAN);

    try {
        $pdo->beginTransaction();

        if ($overrideMethod === 'PUT' && $existing) {
            $newPhotoPath = $existing['photo_path'];
            if ($uploadedPhoto !== null) {
                deleteUploadedImage($existing['photo_path']);
                $newPhotoPath = $uploadedPhoto;
            } elseif ($removePhoto) {
                deleteUploadedImage($existing['photo_path']);
                $newPhotoPath = null;
            }

            $upd = $pdo->prepare('
                UPDATE customers
                SET customer_name = ?, contact_person = ?, mobile = ?, whatsapp_number = ?,
                    whatsapp_opt_in = ?, email = ?, gstin = ?, pan = ?, billing_address = ?,
                    credit_limit = ?, credit_days = ?, payment_terms = ?, photo_path = ?
                WHERE id = ? AND plant_id = ?
            ');
            $upd->execute([
                $customerName, $contactPerson, $mobile, $whatsappNumber,
                $whatsappOptIn, $email, $gstin, $pan, $billingAddress,
                $creditLimit, $creditDays, $paymentTerms, $newPhotoPath,
                $id, $plantId,
            ]);

            $pdo->prepare('UPDATE customer_sites SET is_active = 0 WHERE customer_id = ?')->execute([$id]);
            $customerId = $id;
        } else {
            $signedOpening = ($openingType === 'ADVANCE') ? -abs($openingBalance) : abs($openingBalance);
            $balanceType = ($openingType === 'ADVANCE') ? 'ADVANCE' : 'RECEIVABLE';
            $ins = $pdo->prepare('
                INSERT INTO customers
                    (plant_id, customer_name, contact_person, mobile, whatsapp_number, whatsapp_opt_in,
                     email, gstin, pan, billing_address, credit_limit, credit_days, payment_terms,
                     opening_balance, balance_type, photo_path, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $ins->execute([
                $plantId, $customerName, $contactPerson, $mobile, $whatsappNumber, $whatsappOptIn,
                $email, $gstin, $pan, $billingAddress, $creditLimit, $creditDays, $paymentTerms,
                $signedOpening, $balanceType, $uploadedPhoto,
            ]);
            $customerId = (int) $pdo->lastInsertId();

            if (abs($openingBalance) > 0) {
                $voucherNo = nextVoucherNumber($pdo, $plantId, 'OPENING');
                $debit = $openingType === 'ADVANCE' ? 0.00 : abs($openingBalance);
                $credit = $openingType === 'ADVANCE' ? abs($openingBalance) : 0.00;
                $pdo->prepare("
                    INSERT INTO account_transactions
                        (plant_id, customer_id, txn_date, txn_type, voucher_no, debit_amount, credit_amount,
                         payment_mode, cheque_status, remarks, is_cancelled, created_by)
                    VALUES (?, ?, CURDATE(), 'OPENING', ?, ?, ?, 'NA', 'NA', ?, 0, ?)
                ")->execute([
                    $plantId,
                    $customerId,
                    $voucherNo,
                    $debit,
                    $credit,
                    $openingType === 'ADVANCE' ? 'Opening Advance Held' : 'Opening Receivable Balance',
                    (int) $user['id'],
                ]);
            }
        }

        $siteIns = $pdo->prepare('
            INSERT INTO customer_sites (customer_id, site_name, site_address, distance_km, contact_name, contact_mobile, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ');
        foreach ($sites as $s) {
            $sName = trim((string) ($s['site_name'] ?? ''));
            if ($sName === '') {
                continue;
            }
            $sAddr = trim((string) ($s['site_address'] ?? $s['address'] ?? '')) ?: null;
            $sDist = isset($s['distance_km']) && $s['distance_km'] !== '' ? max(0.0, (float) $s['distance_km']) : 0.0;
            $sContact = trim((string) ($s['contact_name'] ?? $s['site_contact'] ?? '')) ?: null;
            $sMob = preg_replace('/\D+/', '', (string) ($s['contact_mobile'] ?? '')) ?: null;
            $siteIns->execute([$customerId, $sName, $sAddr, $sDist, $sContact, $sMob]);
        }

        $pdo->commit();

        $outStmt = $pdo->prepare('SELECT * FROM customers WHERE id = ? LIMIT 1');
        $outStmt->execute([$customerId]);
        $saved = $outStmt->fetch();

        jsonResponse([
            'success'  => true,
            'message'  => $overrideMethod === 'PUT' ? 'Customer updated.' : 'Customer created.',
            'customer' => $saved,
        ], $overrideMethod === 'PUT' ? 200 : 201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($uploadedPhoto !== null) {
            deleteUploadedImage($uploadedPhoto);
        }
        jsonResponse(['success' => false, 'error' => 'Failed to save customer: ' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    $user = requirePermission('masters', 'delete');
    $plantId = resolvePlantId($pdo, $user);
    $input = getJsonInput();
    $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'error' => 'Customer id is required.'], 422);
    }
    $upd = $pdo->prepare('UPDATE customers SET is_active = 0 WHERE id = ? AND plant_id = ?');
    $upd->execute([$id, $plantId]);
    jsonResponse(['success' => true, 'message' => 'Customer archived.']);
}

jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
