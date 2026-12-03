<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\RequestContext;
use App\Repositories\ComplianceRepository;
use App\Repositories\HrRepository;
use App\Repositories\ReportRepository;
use PDO;

/**
 * Whitelisted, RBAC- and tenant-scoped read-only assistant tool router (zero dynamic SQL).
 */
final class AssistantToolRegistry
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ReportRepository $reports,
        private readonly OutstandingService $outstanding,
        private readonly ComplianceRepository $compliance,
        private readonly HrRepository $hr,
        private readonly AuditService $audit
    ) {
    }

    public function handleQuery(RequestContext $context, AiProviderInterface $provider, string $question): array
    {
        $pdo = $this->connection->getPdo();
        $companyId = (int) $context->companyId;
        $plantId = (int) $context->plantId;
        $toolSpec = $this->resolveIntent($question);

        if (!$provider->isEnabled()) {
            $this->logQuery($pdo, $companyId, $plantId, $context->userId, $question, $toolSpec['tool'], 'DISABLED');
            throw new ApiException('FEATURE_DISABLED', 'Optional AI Assistant is disabled (AI_ASSISTANT_ENABLED=false).', 503);
        }

        if (!$context->hasPermission($toolSpec['permission'])) {
            $this->logQuery($pdo, $companyId, $plantId, $context->userId, $question, $toolSpec['tool'], 'DENIED');
            $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'assistant.rbac_denied', 'ai_query', $toolSpec['tool'], null, ['required_permission' => $toolSpec['permission']]);
            throw new ApiException('FORBIDDEN', "Missing permission '{$toolSpec['permission']}' for {$toolSpec['tool']}.", 403);
        }

        $facts = $this->executeWhitelistedTool($toolSpec['tool'], $companyId, $plantId);
        $sanitized = $this->stripPii($facts);
        $answer = $provider->summarize(
            'You are SBM Stone ERP read-only assistant. Summarize strictly from the provided JSON facts without inventing numbers.',
            $question,
            $sanitized
        );

        $this->logQuery($pdo, $companyId, $plantId, $context->userId, $question, $toolSpec['tool'], 'COMPLETED');
        $this->audit->record($pdo, $companyId, $plantId, $context->userId, 'assistant.query', 'ai_query', $toolSpec['tool'], null, ['question' => substr($question, 0, 120)]);

        return [
            'resolved_tool' => $toolSpec['tool'],
            'required_permission' => $toolSpec['permission'],
            'answer' => $answer,
            'facts' => $sanitized,
        ];
    }

    /** @return array{tool: string, permission: string} */
    private function resolveIntent(string $question): array
    {
        $q = strtolower($question);
        if (str_contains($q, 'payroll') || str_contains($q, 'salary') || str_contains($q, 'wage') || str_contains($q, 'employee')) {
            return ['tool' => 'payroll_summary', 'permission' => 'payroll.manage'];
        }
        if (str_contains($q, 'gst') || str_contains($q, 'tax') || str_contains($q, 'revenue') || str_contains($q, 'invoice')) {
            return ['tool' => 'sales_gst_summary', 'permission' => 'reports.financial.view'];
        }
        if (str_contains($q, 'outstanding') || str_contains($q, 'receivable') || str_contains($q, 'due') || str_contains($q, 'balance')) {
            return ['tool' => 'outstanding_summary', 'permission' => 'payment.view'];
        }
        if (str_contains($q, 'compliance') || str_contains($q, 'expiry') || str_contains($q, 'permit') || str_contains($q, 'cto')) {
            return ['tool' => 'compliance_expiry', 'permission' => 'compliance.view'];
        }
        if (str_contains($q, 'stock') || str_contains($q, 'inventory') || str_contains($q, 'boulder')) {
            return ['tool' => 'inventory_summary', 'permission' => 'inventory.view'];
        }
        return ['tool' => 'production_overview', 'permission' => 'reports.operational.view'];
    }

    /** @return array<string, mixed> */
    private function executeWhitelistedTool(string $tool, int $companyId, int $plantId): array
    {
        return match ($tool) {
            'payroll_summary' => [
                'recent_payroll_runs' => array_slice($this->hr->listPayroll($companyId, $plantId, null, 1, 10)['items'], 0, 10),
            ],
            'sales_gst_summary' => [
                'overview' => $this->reports->getOverview($companyId, $plantId),
                'gst_register_rows' => array_slice($this->reports->gstSalesRegister($companyId, $plantId, null, null), 0, 10),
            ],
            'outstanding_summary' => [
                'summary' => $this->outstanding->getSummary($companyId),
            ],
            'compliance_expiry' => [
                'documents' => array_slice($this->compliance->listDocuments($companyId, $plantId, 1, 20)['items'], 0, 20),
            ],
            'inventory_summary' => [
                'items' => $this->reports->inventoryReport($companyId, $plantId),
            ],
            default => [
                'overview' => $this->reports->getOverview($companyId, $plantId),
            ],
        };
    }

    /** Recursively removes PII fields (email, phone) before sending facts to an LLM. */
    private function stripPii(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && in_array(strtolower($k), ['email', 'phone', 'password_hash', 'gstin', 'pan'], true)) {
                continue;
            }
            $out[$k] = is_array($v) ? $this->stripPii($v) : $v;
        }
        return $out;
    }

    private function logQuery(PDO $pdo, int $companyId, int $plantId, int $userId, string $question, string $tool, string $status): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO ai_query_logs (company_id, plant_id, user_id, question, resolved_tool, status)
             VALUES (:cid, :pid, :uid, :q, :tool, :st)'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':uid' => $userId,
            ':q' => substr($question, 0, 500),
            ':tool' => $tool,
            ':st' => $status,
        ]);
    }
}
