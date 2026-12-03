<?php

declare(strict_types=1);

/**
 * Phase 13 Notifications, Reminder Runner Idempotency & Mailer/SMS Abstraction Tests.
 * Usage: C:\xampp\php\php.exe backend\tests\Phase13NotificationsTest.php
 */

use App\Bootstrap\AppKernel;
use App\Bootstrap\Autoloader;
use App\Contracts\MailerInterface;
use App\Contracts\SmsProviderInterface;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\ComplianceRepository;
use App\Services\AuditService;
use App\Services\ReminderRunnerService;

$backendRoot = dirname(__DIR__);
require_once $backendRoot . '/src/Bootstrap/Autoloader.php';
Autoloader::register('App\\', $backendRoot . '/src');

$kernel = new AppKernel($backendRoot);
$pdo = $kernel->connection->getPdo();

$assert = static function (bool $cond, string $message): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
};

$dispatch = static function (
    AppKernel $kernel,
    string $method,
    string $path,
    array $body = [],
    array $headers = []
): array {
    $parsedPath = (string) (parse_url($path, PHP_URL_PATH) ?: $path);
    $queryStr = (string) (parse_url($path, PHP_URL_QUERY) ?: '');
    $queryArr = [];
    if ($queryStr !== '') {
        parse_str($queryStr, $queryArr);
    }
    $req = new Request(
        'test_' . bin2hex(random_bytes(4)),
        $method,
        $parsedPath,
        array_change_key_case($headers, CASE_LOWER),
        $queryArr,
        $body,
        [],
        json_encode($body) ?: ''
    );
    Response::$lastStatusCode = 200;
    ob_start();
    $kernel->handle($req);
    $raw = (string) ob_get_clean();
    $decoded = json_decode($raw, true);
    return ['status' => Response::$lastStatusCode, 'json' => is_array($decoded) ? $decoded : []];
};

$suffix = strtoupper(bin2hex(random_bytes(3)));
$docId = null;
$custId = null;

try {
    $login = $dispatch($kernel, 'POST', '/v1/auth/login', [
        'email' => 'admin@sbmstone.local',
        'password' => 'SbmAdmin@2026',
    ]);
    $csrf = (string) ($login['json']['data']['csrf_token'] ?? '');

    // Seed an expiring compliance doc
    $cd = $dispatch($kernel, 'POST', '/v1/compliance-documents', [
        'document_type' => 'POLLUTION_CHECK',
        'document_number' => 'PC_' . $suffix,
        'title' => 'Phase 13 Pollution Certificate',
        'expiry_date' => '2026-12-10',
    ], ['X-CSRF-Token' => $csrf]);
    $assert($cd['status'] === 201, 'Compliance doc seeded for reminder test');
    $docId = (int) $cd['json']['data']['id'];

    // Run reminders on synthetic future date 2099-01-01 so doc is guaranteed expired/deduped cleanly
    $runDate = '2099-' . substr($suffix, 0, 2) . '-' . sprintf('%02d', (hexdec(substr($suffix, 2, 2)) % 28) + 1);
    // Format valid YYYY-MM-DD using numeric month/day
    $runDate = sprintf('2099-%02d-%02d', (hexdec(substr($suffix, 0, 2)) % 12) + 1, (hexdec(substr($suffix, 2, 2)) % 28) + 1);

    $r1 = $kernel->reminderRunner->runDailyReminders(1, $runDate);
    $assert($r1['compliance_notifications'] >= 1 && $r1['logs_written'] >= 1, 'Daily reminder runner generated compliance notification & log');

    // Second run on SAME date must NOT duplicate alerts (idempotent per day)
    $r2 = $kernel->reminderRunner->runDailyReminders(1, $runDate);
    $assert($r2['compliance_notifications'] === 0 && $r2['payment_notifications'] === 0, 'Same-day second reminder run produces 0 duplicate notifications');

    // Notification inbox & mark-read flow
    $inbox = $dispatch($kernel, 'GET', '/v1/notifications?unread=1');
    $assert($inbox['status'] === 200 && count($inbox['json']['data'] ?? []) >= 1, 'Notifications inbox lists unread alert');
    $notifId = (int) $inbox['json']['data'][0]['id'];

    $readRes = $dispatch($kernel, 'POST', "/v1/notifications/{$notifId}/read", [], ['X-CSRF-Token' => $csrf]);
    $assert($readRes['status'] === 200 && (int) ($readRes['json']['data']['is_read'] ?? 0) === 1, 'Notification marked read cleanly');

    // Test swapped mock MailerInterface & SmsProviderInterface for manual customer reminder
    $c = $dispatch($kernel, 'POST', '/v1/customers', [
        'code' => 'P13C_' . $suffix,
        'name' => 'Phase 13 Reminder Customer',
        'email' => "p13_{$suffix}@example.local",
        'phone' => '9876543210',
    ], ['X-CSRF-Token' => $csrf]);
    $custId = (int) $c['json']['data']['id'];

    $captured = ['emails' => 0, 'sms' => 0];
    $mockMailer = new class($captured) implements MailerInterface {
        public function __construct(private array &$cap) {}
        public function send(string $toEmail, string $subject, string $bodyText): bool { $this->cap['emails']++; return true; }
    };
    $mockSms = new class($captured) implements SmsProviderInterface {
        public function __construct(private array &$cap) {}
        public function send(string $phoneNumber, string $message): bool { $this->cap['sms']++; return true; }
    };

    $customRunner = new ReminderRunnerService($kernel->connection, new ComplianceRepository($kernel->connection), $mockMailer, $mockSms, new AuditService());
    $manual = $customRunner->sendManualCustomerReminder(1, 1, 1, $custId, 'BOTH', 'Please settle invoice');
    $assert($captured['emails'] === 1 && $captured['sms'] === 1 && $manual['dispatches_logged'] === 2, 'Swappable MailerInterface & SmsProviderInterface dispatched and logged cleanly');

    // Verify CLI job file compiles & runs cleanly
    $cliOut = [];
    $cliCode = 0;
    exec('C:\xampp\php\php.exe database\jobs\run_reminders.php', $cliOut, $cliCode);
    $assert($cliCode === 0, 'CLI reminder job database/jobs/run_reminders.php executed with exit code 0');

    echo "ALL PHASE 13 TESTS PASSED.\n";
} finally {
    if ($docId !== null) {
        $pdo->exec("DELETE FROM compliance_documents WHERE id = {$docId}");
        $pdo->exec("DELETE FROM notifications WHERE entity_type = 'compliance_document' AND entity_id = '{$docId}'");
        $pdo->exec("DELETE FROM notification_logs WHERE dedup_key LIKE 'COMP_{$docId}_%'");
    }
    if ($custId !== null) {
        $pdo->exec("DELETE FROM notification_logs WHERE dedup_key LIKE 'MANUAL_{$custId}_%'");
        $pdo->exec("DELETE FROM customers WHERE id = {$custId}");
    }
}
