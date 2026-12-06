<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\NotificationRepository;
use App\Repositories\NotificationSettingsRepository;
use App\Repositories\PushSubscriptionRepository;
use App\Services\ReminderRunnerService;
use App\Services\WebPushService;

final class NotificationController
{
    public function __construct(
        private readonly NotificationRepository $repo,
        private readonly ReminderRunnerService $runner,
        private readonly ?PushSubscriptionRepository $pushRepo = null,
        private readonly ?WebPushService $webPush = null,
        private readonly ?NotificationSettingsRepository $settingsRepo = null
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

    public function pushConfig(Request $request): void
    {
        if ($this->webPush === null || $this->pushRepo === null) {
            throw new ApiException('PUSH_NOT_CONFIGURED', 'Web Push service is not configured.', 500);
        }
        $ctx = $request->context;
        $activeCount = $this->pushRepo->countActiveForUser((int) $ctx->companyId, $ctx->userId);

        Response::json([
            'public_key' => $this->webPush->getPublicKey(),
            'active_subscriptions' => $activeCount,
        ], 200, $request->requestId);
    }

    public function pushSubscribe(Request $request): void
    {
        if ($this->pushRepo === null) {
            throw new ApiException('PUSH_NOT_CONFIGURED', 'Web Push service is not configured.', 500);
        }
        $ctx = $request->context;
        $endpoint = trim((string) ($request->body['endpoint'] ?? ''));
        $keys = is_array($request->body['keys'] ?? null) ? $request->body['keys'] : [];
        $p256dh = trim((string) ($keys['p256dh'] ?? ''));
        $auth = trim((string) ($keys['auth'] ?? ''));

        if ($endpoint === '' || !filter_var($endpoint, FILTER_VALIDATE_URL)) {
            throw new ApiException('INVALID_ENDPOINT', 'A valid push subscription endpoint URL is required.', 422);
        }
        if ($p256dh === '' || $auth === '') {
            throw new ApiException('INVALID_PUSH_KEYS', 'Push subscription keys (p256dh and auth) are required.', 422);
        }

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $id = $this->pushRepo->upsert(
            (int) $ctx->companyId,
            $ctx->userId,
            $endpoint,
            $p256dh,
            $auth,
            is_string($userAgent) ? $userAgent : null
        );

        Response::json(['subscribed' => true, 'id' => $id], 201, $request->requestId);
    }

    public function pushUnsubscribe(Request $request): void
    {
        if ($this->pushRepo === null) {
            throw new ApiException('PUSH_NOT_CONFIGURED', 'Web Push service is not configured.', 500);
        }
        $ctx = $request->context;
        $endpoint = trim((string) ($request->body['endpoint'] ?? ''));
        if ($endpoint === '') {
            throw new ApiException('INVALID_ENDPOINT', 'Push subscription endpoint is required.', 422);
        }

        $removed = $this->pushRepo->deactivateByEndpoint((int) $ctx->companyId, $ctx->userId, $endpoint);
        Response::json(['unsubscribed' => $removed], 200, $request->requestId);
    }

    public function pushTest(Request $request): void
    {
        if ($this->webPush === null) {
            throw new ApiException('PUSH_NOT_CONFIGURED', 'Web Push service is not configured.', 500);
        }
        $ctx = $request->context;
        $result = $this->webPush->sendToTarget(
            (int) $ctx->companyId,
            $ctx->userId,
            'SBM Stone — Test Notification',
            'Web Push notifications are active on this device.',
            '/notifications'
        );

        Response::json($result, 200, $request->requestId);
    }

    public function getSettings(Request $request): void
    {
        if ($this->settingsRepo === null) {
            throw new ApiException('SETTINGS_NOT_CONFIGURED', 'Notification settings repository is not configured.', 500);
        }
        $ctx = $request->context;
        $items = $this->settingsRepo->listForCompany((int) $ctx->companyId);
        Response::json($items, 200, $request->requestId);
    }

    public function updateSetting(Request $request): void
    {
        if ($this->settingsRepo === null) {
            throw new ApiException('SETTINGS_NOT_CONFIGURED', 'Notification settings repository is not configured.', 500);
        }
        $ctx = $request->context;
        $eventKey = trim((string) ($request->body['event_key'] ?? ''));
        if ($eventKey === '') {
            throw new ApiException('INVALID_EVENT_KEY', 'event_key is required.', 422);
        }

        $sendToOwner = (bool) ($request->body['send_to_owner'] ?? true);
        $sendPush = (bool) ($request->body['send_push'] ?? true);

        $updated = $this->settingsRepo->updateToggle(
            (int) $ctx->companyId,
            $eventKey,
            $sendToOwner,
            $sendPush,
            $ctx->userId
        );

        if (!$updated) {
            throw new ApiException('EVENT_NOT_FOUND', 'Notification event key not found.', 404);
        }

        Response::json([
            'event_key' => $eventKey,
            'send_to_owner' => $sendToOwner ? 1 : 0,
            'send_push' => $sendPush ? 1 : 0,
        ], 200, $request->requestId);
    }
}
