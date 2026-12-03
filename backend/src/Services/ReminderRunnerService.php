<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\MailerInterface;
use App\Contracts\SmsProviderInterface;
use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Repositories\ComplianceRepository;
use PDO;

/**
 * Evaluates compliance expiry and overdue invoices to generate idempotent daily notifications and email/SMS dispatches.
 */
final class ReminderRunnerService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ComplianceRepository $complianceRepo,
        private readonly MailerInterface $mailer,
        private readonly SmsProviderInterface $sms,
        private readonly AuditService $audit
    ) {
    }

    /**
     * Runs daily reminders across all active companies (or a single company), deduped per day.
     *
     * @return array{run_date: string, compliance_notifications: int, payment_notifications: int, logs_written: int}
     */
    public function runDailyReminders(?int $companyId = null, ?string $runDate = null): array
    {
        $pdo = $this->connection->getPdo();
        $today = $runDate ?? date('Y-m-d');

        $compFilter = $companyId !== null ? 'WHERE id = :cid AND is_active = 1' : 'WHERE is_active = 1';
        $cStmt = $pdo->prepare("SELECT id, legal_name FROM companies {$compFilter}");
        $cStmt->execute($companyId !== null ? [':cid' => $companyId] : []);
        $companies = $cStmt->fetchAll(PDO::FETCH_ASSOC);

        $compAlerts = 0;
        $payAlerts = 0;
        $logsWritten = 0;

        foreach ($companies as $comp) {
            $cid = (int) $comp['id'];
            $leadDays = $this->complianceRepo->maxLeadDays($cid);

            // 1. Compliance Expiry Alerts
            $docsStmt = $pdo->prepare('SELECT * FROM compliance_documents WHERE company_id = :cid');
            $docsStmt->execute([':cid' => $cid]);
            foreach ($docsStmt->fetchAll(PDO::FETCH_ASSOC) as $doc) {
                $eval = ComplianceExpiryEvaluator::evaluate((string) $doc['expiry_date'], $leadDays, $today);
                if ($eval['expiry_status'] === 'VALID') {
                    continue;
                }
                $severity = $eval['expiry_status'] === 'EXPIRED' ? 'CRITICAL' : 'WARNING';
                $title = "{$doc['document_type']} ({$doc['document_number']}) {$eval['expiry_status']}";
                $body = "{$doc['title']} expires on {$doc['expiry_date']} (renewal status: {$doc['renewal_status']}).";
                $dedup = sprintf('COMP_%d_%s', (int) $doc['id'], $today);

                if ($this->insertInAppNotification($pdo, $cid, (int) $doc['plant_id'], null, 'COMPLIANCE_EXPIRY', $severity, $title, $body, 'compliance_document', (string) $doc['id'], $dedup)) {
                    $compAlerts++;
                }
                if ($this->insertNotificationLog($pdo, $cid, (int) $doc['plant_id'], 'IN_APP', "company:{$cid}", 'COMPLIANCE_EXPIRY', $title, $body, $dedup, 'SENT')) {
                    $logsWritten++;
                }
            }

            // 2. Overdue Finalized Invoices Alerts
            $invStmt = $pdo->prepare(
                "SELECT i.id, i.plant_id, i.invoice_number, i.due_date, i.total_paise, i.allocated_paise,
                        c.id AS customer_id, c.name AS customer_name, c.email AS customer_email, c.phone AS customer_phone
                 FROM invoices i
                 JOIN customers c ON c.id = i.customer_id
                 WHERE i.company_id = :cid AND i.status = 'FINALIZED' AND i.due_date < :today AND (i.total_paise - i.allocated_paise) > 0"
            );
            $invStmt->execute([':cid' => $cid, ':today' => $today]);
            foreach ($invStmt->fetchAll(PDO::FETCH_ASSOC) as $inv) {
                $balancePaise = (int) $inv['total_paise'] - (int) $inv['allocated_paise'];
                $rupees = number_format($balancePaise / 100, 2);
                $title = "Overdue Invoice {$inv['invoice_number']} — {$inv['customer_name']}";
                $body = "Invoice {$inv['invoice_number']} due on {$inv['due_date']} has ₹{$rupees} pending.";
                $dedup = sprintf('INV_%d_%s', (int) $inv['id'], $today);

                if ($this->insertInAppNotification($pdo, $cid, (int) $inv['plant_id'], null, 'PAYMENT_OVERDUE', 'WARNING', $title, $body, 'invoice', (string) $inv['id'], $dedup)) {
                    $payAlerts++;
                }
                $logsWritten += $this->dispatchCustomerChannels($pdo, $cid, (int) $inv['plant_id'], (string) ($inv['customer_email'] ?? ''), (string) ($inv['customer_phone'] ?? ''), 'PAYMENT_OVERDUE', $title, $body, $dedup);
            }
        }

        return [
            'run_date' => $today,
            'compliance_notifications' => $compAlerts,
            'payment_notifications' => $payAlerts,
            'logs_written' => $logsWritten,
        ];
    }

    public function sendManualCustomerReminder(int $companyId, ?int $plantId, int $actorUserId, int $customerId, string $channel = 'BOTH', ?string $customNote = null): array
    {
        $pdo = $this->connection->getPdo();
        $cStmt = $pdo->prepare('SELECT id, code, name, email, phone FROM customers WHERE id = :id AND company_id = :cid LIMIT 1');
        $cStmt->execute([':id' => $customerId, ':cid' => $companyId]);
        $cust = $cStmt->fetch(PDO::FETCH_ASSOC);
        if (!$cust) {
            throw new ApiException('CUSTOMER_NOT_FOUND', 'Customer not found in company.', 404);
        }

        $balStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(total_paise - allocated_paise), 0) FROM invoices WHERE company_id = :cid AND customer_id = :cust AND status = 'FINALIZED'"
        );
        $balStmt->execute([':cid' => $companyId, ':cust' => $customerId]);
        $duePaise = max(0, (int) $balStmt->fetchColumn());
        $rupees = number_format($duePaise / 100, 2);

        $subject = "Payment Reminder — {$cust['name']}";
        $body = "Dear {$cust['name']}, your current outstanding invoice balance is ₹{$rupees}." . ($customNote ? " Note: {$customNote}" : '');
        $dedup = 'MANUAL_' . $customerId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(2));

        $sentLogs = 0;
        if (in_array($channel, ['EMAIL', 'BOTH'], true) && !empty($cust['email'])) {
            $ok = $this->mailer->send((string) $cust['email'], $subject, $body);
            $this->insertNotificationLog($pdo, $companyId, $plantId, 'EMAIL', (string) $cust['email'], 'PAYMENT_REMINDER_MANUAL', $subject, $body, $dedup, $ok ? 'SENT' : 'FAILED');
            $sentLogs++;
        }
        if (in_array($channel, ['SMS', 'BOTH'], true) && !empty($cust['phone'])) {
            $ok = $this->sms->send((string) $cust['phone'], $body);
            $this->insertNotificationLog($pdo, $companyId, $plantId, 'SMS', (string) $cust['phone'], 'PAYMENT_REMINDER_MANUAL', $subject, $body, $dedup, $ok ? 'SENT' : 'FAILED');
            $sentLogs++;
        }
        if ($sentLogs === 0) {
            // Always log in-app/audit record even if customer email/phone is blank locally
            $this->insertNotificationLog($pdo, $companyId, $plantId, 'IN_APP', "customer:{$customerId}", 'PAYMENT_REMINDER_MANUAL', $subject, $body, $dedup, 'SKIPPED', 'Customer has no email/phone configured');
            $sentLogs++;
        }

        $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'reminder.manual_dispatch', 'customer', $customerId, null, ['channel' => $channel, 'outstanding_paise' => $duePaise]);
        return ['customer_id' => $customerId, 'outstanding_paise' => $duePaise, 'dispatches_logged' => $sentLogs];
    }

    private function dispatchCustomerChannels(
        PDO $pdo,
        int $companyId,
        ?int $plantId,
        string $email,
        string $phone,
        string $templateCode,
        string $subject,
        string $body,
        string $dedupKey
    ): int {
        $count = 0;
        if ($email !== '' && !$this->logExists($pdo, $companyId, 'EMAIL', $dedupKey)) {
            $ok = $this->mailer->send($email, $subject, $body);
            if ($this->insertNotificationLog($pdo, $companyId, $plantId, 'EMAIL', $email, $templateCode, $subject, $body, $dedupKey, $ok ? 'SENT' : 'FAILED')) {
                $count++;
            }
        }
        if ($phone !== '' && !$this->logExists($pdo, $companyId, 'SMS', $dedupKey)) {
            $ok = $this->sms->send($phone, $body);
            if ($this->insertNotificationLog($pdo, $companyId, $plantId, 'SMS', $phone, $templateCode, $subject, $body, $dedupKey, $ok ? 'SENT' : 'FAILED')) {
                $count++;
            }
        }
        if ($email === '' && $phone === '') {
            if ($this->insertNotificationLog($pdo, $companyId, $plantId, 'IN_APP', "company:{$companyId}", $templateCode, $subject, $body, $dedupKey, 'SENT')) {
                $count++;
            }
        }
        return $count;
    }

    private function logExists(PDO $pdo, int $companyId, string $channel, string $dedupKey): bool
    {
        $stmt = $pdo->prepare('SELECT 1 FROM notification_logs WHERE company_id = :cid AND channel = :ch AND dedup_key = :dk LIMIT 1');
        $stmt->execute([':cid' => $companyId, ':ch' => $channel, ':dk' => $dedupKey]);
        return (bool) $stmt->fetchColumn();
    }

    private function insertInAppNotification(
        PDO $pdo,
        int $companyId,
        ?int $plantId,
        ?int $userId,
        string $category,
        string $severity,
        string $title,
        string $body,
        string $entityType,
        string $entityId,
        string $dedupKey
    ): bool {
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO notifications
             (company_id, plant_id, user_id, category, severity, title, body, entity_type, entity_id, dedup_key)
             VALUES (:cid, :pid, :uid, :cat, :sev, :title, :body, :et, :eid, :dk)'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':uid' => $userId,
            ':cat' => $category,
            ':sev' => $severity,
            ':title' => substr($title, 0, 180),
            ':body' => substr($body, 0, 500),
            ':et' => $entityType,
            ':eid' => $entityId,
            ':dk' => $dedupKey,
        ]);
        return $stmt->rowCount() > 0;
    }

    private function insertNotificationLog(
        PDO $pdo,
        int $companyId,
        ?int $plantId,
        string $channel,
        string $recipient,
        string $templateCode,
        ?string $subject,
        string $preview,
        string $dedupKey,
        string $status,
        ?string $err = null
    ): bool {
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO notification_logs
             (company_id, plant_id, channel, recipient, template_code, subject, message_preview, dedup_key, status, error_message)
             VALUES (:cid, :pid, :ch, :rec, :tpl, :sub, :prev, :dk, :st, :err)'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':ch' => $channel,
            ':rec' => substr($recipient, 0, 191),
            ':tpl' => $templateCode,
            ':sub' => $subject !== null ? substr($subject, 0, 200) : null,
            ':prev' => substr($preview, 0, 500),
            ':dk' => $dedupKey,
            ':st' => $status,
            ':err' => $err !== null ? substr($err, 0, 255) : null,
        ]);
        return $stmt->rowCount() > 0;
    }
}
