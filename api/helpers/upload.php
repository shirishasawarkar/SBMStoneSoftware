<?php
declare(strict_types=1);

/**
 * Reusable optional image upload helper for Customers, Vehicles, and Suppliers.
 * Stores files under C:\xampp\htdocs\SBM\uploads\{subFolder}\ and returns /uploads/{subFolder}/{filename}.
 */
function handleOptionalImageUpload(string $fileField, string $subFolder): ?string
{
    $allowedFolders = ['customers' => 'cust', 'vehicles' => 'veh', 'suppliers' => 'sup', 'weighbridge' => 'wb', 'employees' => 'emp'];
    if (!isset($allowedFolders[$subFolder])) {
        jsonResponse(['success' => false, 'error' => 'Invalid upload folder.'], 400);
    }

    if (empty($_FILES[$fileField]) || !isset($_FILES[$fileField]['error'])) {
        return null;
    }

    $err = (int) $_FILES[$fileField]['error'];
    if ($err === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($err !== UPLOAD_ERR_OK) {
        jsonResponse(['success' => false, 'error' => 'Photo upload failed (error code ' . $err . ').'], 422);
    }

    $tmpName = (string) ($_FILES[$fileField]['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        jsonResponse(['success' => false, 'error' => 'Invalid uploaded file.'], 422);
    }

    $size = (int) ($_FILES[$fileField]['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        jsonResponse(['success' => false, 'error' => 'Photo must be under 2 MB.'], 422);
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo !== false ? (string) finfo_file($finfo, $tmpName) : '';
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    if (!isset($allowedMime[$mime])) {
        jsonResponse(['success' => false, 'error' => 'Photo must be JPG, PNG, or WEBP.'], 422);
    }

    $rootDir = dirname(__DIR__, 2);
    $targetDir = $rootDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $subFolder;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        jsonResponse(['success' => false, 'error' => 'Failed to create upload directory.'], 500);
    }

    $prefix = $allowedFolders[$subFolder];
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(2)) . '.' . $allowedMime[$mime];
    $destPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpName, $destPath)) {
        jsonResponse(['success' => false, 'error' => 'Failed to save uploaded photo.'], 500);
    }

    return "/uploads/{$subFolder}/{$filename}";
}

/**
 * Safely delete an existing uploaded photo under /uploads/ when replaced or removed.
 */
function deleteUploadedImage(?string $photoPath): void
{
    if (!$photoPath || !str_starts_with($photoPath, '/uploads/')) {
        return;
    }
    $uploadsRoot = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads');
    if ($uploadsRoot === false) {
        return;
    }
    $rel = ltrim(substr($photoPath, strlen('/uploads/')), '/\\');
    $fullPath = realpath($uploadsRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel));
    if ($fullPath !== false && str_starts_with($fullPath, $uploadsRoot) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}
