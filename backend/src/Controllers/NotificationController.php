<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\NotificationRepository;
use App\Services\ReminderRunnerService;

final class NotificationController
{
    public function __construct(
        private readonly NotificationRepository $repo,
        private readonly ReminderRunnerService $runner
    ) {
    }

    public function index(Request $request): void
    {
        $ctx = $request->context;
        $page = max(1, (int) ($request->queryParam('page', '1') ?? '1'));
        $perPage = min(200, max(1, (int) ($request->queryParam('per_page', '25') ?? '25')));
        $unreadOnly = ($request->queryParam('unread') === '1' || $request->queryParam('unread') === 'true');
        $res = $this->repo->listNotifications((int) $ctx->companyId, $ctx->userId, $unreadOnly, $page, $perPage);
        $unreadCount = $this->repo->countUnread((int) $ctx->companyId, $ctx->userId);

        Response::json($res['items'], 200, $request->requestId, [
            'pagination' => $res['pagination'],
            'unread_count' => $unreadCount,
        ]);
    }

    public function markRead(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');
        $updated = $this->repo->markRead($id, (int) $ctx->companyId, $ctx->userId);
        if (!$updated) {
            throw new ApiException('NOTIFICATION_NOT_FOUND', 'Notification not found in company scope.', 404);
        }
        Response::json(['id' => $id, 'is_read' => 1], 200, $request->requestId);
    }

    public function logs(Request $request): void
    {
        $ctx = $request->context;
        $page = max(1, (int) ($request->queryParam('page', '1') ?? '1'));
        $perPage = min(200, max(1, (int) ($request->queryParam('per_page', '25') ?? '25')));
        $res = $this->repo->listLogs((int) $ctx->companyId, $page, $perPage);
        Response::json($res['items'], 200, $request->requestId, ['pagination' => $res['pagination']]);
    }

    public function dispatchReminders(Request $request): void
    {
        $ctx = $request->context;
        $custId = isset($request->body['customer_id']) ? (int) $request->body['customer_id'] : 0;
        if ($custId > 0) {
            $channel = strtoupper((string) ($request->body['channel'] ?? 'BOTH'));
            if (!in_array($channel, ['EMAIL', 'SMS', 'BOTH'], true)) {
                $channel = 'BOTH';
            }
            $note = isset($request->body['note']) ? trim((string) $request->body['note']) : null;
            $res = $this->runner->sendManualCustomerReminder((int) $ctx->companyId, $ctx->plantId, $ctx->userId, $custId, $channel, $note ?: null);
            Response::json($res, 200, $request->requestId);
            return;
        }

        $res = $this->runner->runDailyReminders((int) $ctx->companyId);
        Response::json($res, 200, $request->requestId);
    }
}
