<?php
declare(strict_types=1);

require_once __DIR__ . '/_wb_helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$user = requirePermission('weighbridge', 'create');

if (empty($_FILES['snapshot']) || (int) ($_FILES['snapshot']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    jsonResponse(['success' => false, 'error' => 'Snapshot image file is required.'], 422);
}

$tmpName = (string) $_FILES['snapshot']['tmp_name'];
$size = (int) ($_FILES['snapshot']['size'] ?? 0);
if ($size <= 0 || $size > 2 * 1024 * 1024) {
    jsonResponse(['success' => false, 'error' => 'Snapshot must be under 2 MB.'], 422);
}

$allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo !== false ? (string) finfo_file($finfo, $tmpName) : '';
if ($finfo !== false) {
    finfo_close($finfo);
}
if (!isset($allowedMime[$mime])) {
    jsonResponse(['success' => false, 'error' => 'Snapshot must be JPG, PNG, or WEBP.'], 422);
}

$targetDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'weighbridge';
if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
    jsonResponse(['success' => false, 'error' => 'Failed to create weighbridge upload folder.'], 500);
}

$filename = 'wb_' . time() . '_' . bin2hex(random_bytes(2)) . '.' . $allowedMime[$mime];
$dest = $targetDir . DIRECTORY_SEPARATOR . $filename;
if (!move_uploaded_file($tmpName, $dest)) {
    jsonResponse(['success' => false, 'error' => 'Failed to save snapshot.'], 500);
}

jsonResponse([
    'success'    => true,
    'photo_path' => '/uploads/weighbridge/' . $filename,
], 201);
