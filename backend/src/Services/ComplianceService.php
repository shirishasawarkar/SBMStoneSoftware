<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\StorageInterface;
use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Repositories\ComplianceRepository;
use finfo;
use PDO;

/**
 * Manages compliance certificates, strict expiry vs renewal separation, and secure upload/download via StorageInterface.
 */
final class ComplianceService
{
    private const MAX_FILE_BYTES = 5_242_880; // 5 MB
    private const ALLOWED_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(
        private readonly Connection $connection,
        private readonly ComplianceRepository $repo,
        private readonly StorageInterface $storage,
        private readonly AuditService $audit
    ) {
    }

    public function createDocument(int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare(
            'INSERT INTO compliance_documents
             (company_id, plant_id, document_type, document_number, title, issuing_authority, issue_date, expiry_date, renewal_status, created_by)
             VALUES (:cid, :pid, :type, :num, :title, :auth, :idate, :edate, "NONE", :uid)'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':pid' => $plantId,
            ':type' => $data['document_type'],
            ':num' => $data['document_number'],
            ':title' => $data['title'],
            ':auth' => $data['issuing_authority'],
            ':idate' => $data['issue_date'],
            ':edate' => $data['expiry_date'],
            ':uid' => $actorUserId,
        ]);
        $docId = (int) $pdo->lastInsertId();

        if (!empty($data['file_base64'])) {
            $rawName = (string) ($data['file_name'] ?: 'certificate.pdf');
            $bytes = base64_decode((string) $data['file_base64'], true);
            if ($bytes === false) {
                throw new ApiException('INVALID_FILE_ENCODING', 'Invalid base64 file content.', 422);
            }
            $this->attachFileBytes($docId, $companyId, $plantId, $actorUserId, $rawName, $bytes);
        }

        $created = $this->repo->findDocument($docId, $companyId, $plantId) ?? ['id' => $docId];
        $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'compliance.create', 'compliance_document', $docId, null, $created);
        return $this->decorateDocument($created, $companyId);
    }

    public function attachFileBytes(
        int $docId,
        int $companyId,
        int $plantId,
        int $actorUserId,
        string $originalName,
        string $bytes
    ): array {
        $doc = $this->repo->findDocument($docId, $companyId, $plantId);
        if (!$doc) {
            throw new ApiException('DOCUMENT_NOT_FOUND', 'Compliance document not found in active plant.', 404);
        }

        $size = strlen($bytes);
        if ($size === 0 || $size > self::MAX_FILE_BYTES) {
            throw new ApiException('INVALID_FILE_SIZE', 'Uploaded file must be between 1 byte and 5 MB.', 422);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->buffer($bytes);
        if (!isset(self::ALLOWED_MIMES[$detectedMime])) {
            throw new ApiException('UNSUPPORTED_FILE_TYPE', "Unsupported file MIME type ({$detectedMime}). Only PDF, JPEG, and PNG are allowed.", 422);
        }

        $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($originalName)) ?: 'document';
        $ext = self::ALLOWED_MIMES[$detectedMime];
        if (!str_ends_with(strtolower($safeBase), '.' . $ext)) {
            $safeBase .= '.' . $ext;
        }

        $key = sprintf('compliance/c%d_p%d/doc_%d_%s_%s', $companyId, $plantId, $docId, bin2hex(random_bytes(6)), $safeBase);
        $this->storage->put($key, $bytes);

        $pdo = $this->connection->getPdo();
        $pdo->prepare(
            'UPDATE compliance_documents SET file_key = :fk, file_name = :fn, file_mime = :fm, file_size_bytes = :fs WHERE id = :id'
        )->execute([
            ':fk' => $key,
            ':fn' => substr($safeBase, 0, 250),
            ':fm' => $detectedMime,
            ':fs' => $size,
            ':id' => $docId,
        ]);

        $after = $this->repo->findDocument($docId, $companyId, $plantId) ?? [];
        $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'compliance.file_upload', 'compliance_document', $docId, $doc, $after);
        return $this->decorateDocument($after, $companyId);
    }

    public function updateRenewalStatus(int $docId, int $companyId, int $plantId, int $actorUserId, array $data): array
    {
        $pdo = $this->connection->getPdo();
        $before = $this->repo->findDocument($docId, $companyId, $plantId);
        if (!$before) {
            throw new ApiException('DOCUMENT_NOT_FOUND', 'Compliance document not found in active plant.', 404);
        }

        // Strict business rule: renewal_status NEVER masks or alters expiry_date unless explicitly APPROVED with new_expiry_date
        $expiryDate = ($data['renewal_status'] === 'APPROVED' && $data['new_expiry_date'] !== null)
            ? $data['new_expiry_date']
            : $before['expiry_date'];

        $appliedAt = $data['renewal_applied_at'] ?? ($data['renewal_status'] === 'APPLIED' ? ($before['renewal_applied_at'] ?? date('Y-m-d')) : $before['renewal_applied_at']);

        $pdo->prepare(
            'UPDATE compliance_documents
             SET renewal_status = :rs, renewal_applied_at = :rat, renewal_reference = :rref, renewal_notes = :rnotes, expiry_date = :exp
             WHERE id = :id AND company_id = :cid AND plant_id = :pid'
        )->execute([
            ':rs' => $data['renewal_status'],
            ':rat' => $appliedAt,
            ':rref' => $data['renewal_reference'] ?? $before['renewal_reference'],
            ':rnotes' => $data['renewal_notes'] ?? $before['renewal_notes'],
            ':exp' => $expiryDate,
            ':id' => $docId,
            ':cid' => $companyId,
            ':pid' => $plantId,
        ]);

        $after = $this->repo->findDocument($docId, $companyId, $plantId) ?? [];
        $this->audit->record($pdo, $companyId, $plantId, $actorUserId, 'compliance.renewal_status', 'compliance_document', $docId, $before, $after);
        return $this->decorateDocument($after, $companyId);
    }

    /** @return array{bytes: string, mime: string, name: string} */
    public function readDocumentFile(int $docId, int $companyId, int $plantId): array
    {
        $doc = $this->repo->findDocument($docId, $companyId, $plantId);
        if (!$doc) {
            throw new ApiException('DOCUMENT_NOT_FOUND', 'Compliance document not found in active company/plant.', 404);
        }
        if (empty($doc['file_key']) || !$this->storage->exists((string) $doc['file_key'])) {
            throw new ApiException('FILE_NOT_FOUND', 'No uploaded file attached to this compliance document.', 404);
        }

        return [
            'bytes' => $this->storage->get((string) $doc['file_key']),
            'mime' => (string) ($doc['file_mime'] ?: 'application/octet-stream'),
            'name' => (string) ($doc['file_name'] ?: 'compliance-document'),
        ];
    }

    public function upsertRule(int $companyId, int $actorUserId, array $data): array
    {
        $pdo = $this->connection->getPdo();
        $pdo->prepare(
            'INSERT INTO compliance_reminder_rules (company_id, document_type, lead_days, is_active)
             VALUES (:cid, :dt, :ld, 1)
             ON DUPLICATE KEY UPDATE is_active = 1'
        )->execute([':cid' => $companyId, ':dt' => $data['document_type'], ':ld' => $data['lead_days']]);

        $this->audit->record($pdo, $companyId, null, $actorUserId, 'compliance.rule_upsert', 'compliance_reminder_rule', $data['document_type'] . '_' . $data['lead_days'], null, $data);
        return $this->repo->listRules($companyId);
    }

    public function decorateDocument(array $doc, int $companyId): array
    {
        $threshold = $this->repo->maxLeadDays($companyId);
        $eval = ComplianceExpiryEvaluator::evaluate((string) $doc['expiry_date'], $threshold);
        $doc['expiry_status'] = $eval['expiry_status'];
        $doc['days_remaining'] = $eval['days_remaining'];
        return $doc;
    }
}
