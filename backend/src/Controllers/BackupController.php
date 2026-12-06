<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Services\BackupService;

final class BackupController
{
    public function __construct(
        private readonly BackupService $backupService
    ) {
    }

    public function status(Request $request): void
    {
        $companyId = (int) $request->context->companyId;
        $status = $this->backupService->getStatus($companyId);
        Response::json($status, 200, $request->requestId);
    }

    public function rotate(Request $request): void
    {
        $companyId = (int) $request->context->companyId;
        $userId = (int) $request->context->userId;
        $trigger = isset($request->body['trigger']) && is_string($request->body['trigger'])
            ? $request->body['trigger']
            : 'manual';

        $status = $this->backupService->createRotatingBackup(
            companyId: $companyId,
            userId: $userId,
            trigger: $trigger,
            ipAddress: $request->ipAddress
        );

        Response::json($status, 200, $request->requestId);
    }

    public function download(Request $request, string $slot): void
    {
        $companyId = (int) $request->context->companyId;
        $path = $this->backupService->getSlotFilePath($companyId, $slot);
        if ($path === null) {
            throw new ApiException('BACKUP_NOT_FOUND', 'Backup slot not found or empty.', 404);
        }

        $filename = basename($path);
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }
}
