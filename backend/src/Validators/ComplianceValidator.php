<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validation for compliance certificates, renewal status updates, uploads, and reminder rules.
 */
final class ComplianceValidator extends BaseValidator
{
    public const ALLOWED_TYPES = [
        'CTO',
        'CTE',
        'QUARRY_LEASE',
        'EXPLOSIVES',
        'WEIGHBRIDGE_STAMPING',
        'POLLUTION_CHECK',
        'INSURANCE',
        'OTHER',
    ];

    /** @return array<string, mixed> */
    public function validateDocumentCreate(array $input): array
    {
        $this->resetErrors();
        $data = [
            'document_type' => $this->enumVal($input, 'document_type', self::ALLOWED_TYPES, true) ?? 'OTHER',
            'document_number' => strtoupper((string) $this->str($input, 'document_number', true, 80, 2)),
            'title' => $this->str($input, 'title', true, 160, 2),
            'issuing_authority' => $this->str($input, 'issuing_authority', false, 160),
            'issue_date' => $this->dateStr($input, 'issue_date', false),
            'expiry_date' => $this->dateStr($input, 'expiry_date', true),
            'file_name' => $this->str($input, 'file_name', false, 255),
            'file_base64' => isset($input['file_base64']) ? (string) $input['file_base64'] : null,
        ];
        $this->throwIfInvalid();
        return $data;
    }

    /** @return array<string, mixed> */
    public function validateRenewalStatus(array $input): array
    {
        $this->resetErrors();
        $status = $this->enumVal(
            $input,
            'renewal_status',
            ['NONE', 'APPLIED', 'UNDER_REVIEW', 'APPROVED', 'REJECTED'],
            true
        ) ?? 'NONE';
        $appliedAt = $this->dateStr($input, 'renewal_applied_at', false);
        $ref = $this->str($input, 'renewal_reference', false, 100);
        $notes = $this->str($input, 'renewal_notes', false, 255);
        $newExpiry = $this->dateStr($input, 'new_expiry_date', false);

        if ($newExpiry !== null && $status !== 'APPROVED') {
            $this->addError('new_expiry_date', 'Expiry date can only be updated when renewal_status is APPROVED.');
        }

        $this->throwIfInvalid();
        return [
            'renewal_status' => $status,
            'renewal_applied_at' => $appliedAt,
            'renewal_reference' => $ref,
            'renewal_notes' => $notes,
            'new_expiry_date' => $newExpiry,
        ];
    }

    /** @return array<string, mixed> */
    public function validateRule(array $input): array
    {
        $this->resetErrors();
        $allowed = array_merge(['ALL'], self::ALLOWED_TYPES);
        $docType = $this->enumVal($input, 'document_type', $allowed, true) ?? 'ALL';
        $leadDays = $this->intVal($input, 'lead_days', true, 1, 365);
        $this->throwIfInvalid();
        return [
            'document_type' => $docType,
            'lead_days' => $leadDays,
        ];
    }
}
