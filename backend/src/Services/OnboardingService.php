<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Exceptions\ValidationException;
use App\Http\RequestContext;
use App\Repositories\OnboardingRepository;
use DateTimeImmutable;
use PDO;

/**
 * Business logic for Guided Business Onboarding Wizard.
 * Enforces strict tenant isolation, role separation, and transactional persistence.
 */
final class OnboardingService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly OnboardingRepository $onboarding,
        private readonly AuditService $audit
    ) {
    }

    /** @return array<string, mixed> */
    public function getStatus(RequestContext $context): array
    {
        $companyId = $this->requireCompanyId($context);
        $pdo = $this->connection->getPdo();

        $progress = $this->onboarding->ensureProgress($companyId, $context->userId, $context->plantId);
        $steps = $this->onboarding->getSteps($companyId);
        $checklist = $this->onboarding->getChecklist($companyId);

        $companyStmt = $pdo->prepare('SELECT id, code, legal_name, legal_name AS name, trade_name, gstin, pan FROM companies WHERE id = :id LIMIT 1');
        $companyStmt->execute(['id' => $companyId]);
        $company = $companyStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $plantsStmt = $pdo->prepare('SELECT id, name, code, location_address, state_code, weighbridge_unit, is_active FROM plants WHERE company_id = :company_id ORDER BY id ASC');
        $plantsStmt->execute(['company_id' => $companyId]);
        $plants = $plantsStmt->fetchAll(PDO::FETCH_ASSOC);

        $primaryPlant = $plants[0] ?? null;
        $primaryPlantId = $primaryPlant !== null ? (int) $primaryPlant['id'] : null;

        $bizProfile = $this->getSettingJson($pdo, $companyId, 0, 'business_profile');
        $billingProfile = $this->getSettingJson($pdo, $companyId, 0, 'billing_bank_profile');
        $docSeriesSetting = $this->getSettingJson($pdo, $companyId, 0, 'document_series');
        $plantProfile = $primaryPlantId !== null ? $this->getSettingJson($pdo, $companyId, $primaryPlantId, 'plant_profile') : [];
        $dieselSetting = $primaryPlantId !== null ? $this->getSettingJson($pdo, $companyId, $primaryPlantId, 'diesel_opening_liters') : [];
        $wbHardware = $primaryPlantId !== null ? $this->getSettingJson($pdo, $companyId, $primaryPlantId, 'weighbridge_hardware') : [];
        $materialPrefs = $this->getSettingJson($pdo, $companyId, 0, 'material_catalog');

        $business = $company !== null ? array_merge($company, [
            'state_code' => $bizProfile['state_code'] ?? (!empty($company['gstin']) ? substr((string) $company['gstin'], 0, 2) : null),
            'phone' => $bizProfile['phone'] ?? '',
            'email' => $bizProfile['email'] ?? '',
            'financial_year' => $bizProfile['financial_year'] ?? '2026-27',
            'logo_path' => $bizProfile['logo_path'] ?? null,
            'default_gst_rate' => $billingProfile['default_gst_rate'] ?? '5.00',
            'default_payment_terms' => $billingProfile['default_payment_terms'] ?? 'Net 15 Days',
            'bank_name' => $billingProfile['bank_name'] ?? '',
            'account_number' => $billingProfile['account_number'] ?? '',
            'ifsc_code' => $billingProfile['ifsc_code'] ?? '',
            'upi_id' => $billingProfile['upi_id'] ?? '',
        ]) : null;

        $plant = $primaryPlant !== null ? [
            'id' => (int) $primaryPlant['id'],
            'code' => $primaryPlant['code'],
            'plant_name' => $primaryPlant['name'],
            'address' => $primaryPlant['location_address'] ?? '',
            'gps_pin' => $plantProfile['gps_pin'] ?? '',
            'capacity_tph' => $plantProfile['capacity_tph'] ?? '',
            'crusher_license_expiry' => $plantProfile['crusher_license_expiry'] ?? '',
            'pollution_cto_expiry' => $plantProfile['pollution_cto_expiry'] ?? '',
            'mining_lease_expiry' => $plantProfile['mining_lease_expiry'] ?? '',
            'diesel_opening_liters' => $dieselSetting['liters'] ?? '0',
        ] : null;

        $machines = [];
        if ($primaryPlantId !== null) {
            $mStmt = $pdo->prepare('SELECT id, name AS machine_name, category, make_model FROM machinery WHERE company_id = :cid AND plant_id = :pid AND is_active = 1 ORDER BY id ASC');
            $mStmt->execute(['cid' => $companyId, 'pid' => $primaryPlantId]);
            foreach ($mStmt->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
                $machines[] = [
                    'id' => (int) $mRow['id'],
                    'machine_name' => $mRow['machine_name'],
                    'machine_type' => $mRow['make_model'] ?: $this->mapCategoryToLabel((string) $mRow['category']),
                ];
            }
        }

        $materials = $this->hydrateWizardMaterials($pdo, $companyId, $primaryPlantId, $materialPrefs);

        $staffStmt = $pdo->prepare(
            'SELECT u.id, u.full_name, u.phone AS mobile, u.email, ucr.role_id, u.is_active, r.name AS role_name
             FROM user_company_roles ucr
             INNER JOIN users u ON u.id = ucr.user_id
             INNER JOIN roles r ON r.id = ucr.role_id
             WHERE ucr.company_id = :cid AND ucr.user_id != :uid AND ucr.is_active = 1
             ORDER BY u.id ASC'
        );
        $staffStmt->execute(['cid' => $companyId, 'uid' => $context->userId]);
        $staff = $staffStmt->fetchAll(PDO::FETCH_ASSOC);

        $roles = $pdo->query('SELECT id, code, name AS role_name, description FROM roles ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);

        $stepMap = [
            'welcome' => 1,
            'business_type' => 1,
            'company_details' => 1,
            'plant_details' => 2,
            'financial_preferences' => 3,
            'products_rates' => 4,
            'vehicles_weighbridge' => 5,
            'employees_users' => 6,
            'review' => 6,
        ];
        $currentKey = (string) ($progress['current_step'] ?? 'company_details');
        $wizardStep = $stepMap[$currentKey] ?? 1;

        return [
            'progress' => $progress,
            'steps' => $steps,
            'checklist' => $checklist,
            'company' => $company,
            'plants' => $plants,
            'is_platform_super_admin' => $context->isSuperAdmin,
            'onboarding_step' => $wizardStep,
            'onboarding_completed' => (($progress['status'] ?? '') === 'COMPLETED') ? 1 : 0,
            'business' => $business,
            'plant' => $plant,
            'machines' => $machines,
            'document_series' => $docSeriesSetting['series'] ?? [],
            'materials' => $materials,
            'weighbridge' => $wbHardware !== [] ? $wbHardware : null,
            'staff' => $staff,
            'roles' => $roles,
        ];
    }

    /** @return array<string, mixed> */
    public function getDashboardSummary(RequestContext $context): array
    {
        $companyId = $this->requireCompanyId($context);
        $pdo = $this->connection->getPdo();

        $status = $this->getStatus($context);
        $plant = $status['plant'];
        $plantId = $plant !== null ? (int) $plant['id'] : null;

        $matStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE company_id = :cid AND is_active = 1');
        $matStmt->execute(['cid' => $companyId]);
        $materialsCount = (int) $matStmt->fetchColumn();

        $machinesCount = count($status['machines']);

        $staffStmt = $pdo->prepare('SELECT COUNT(*) FROM user_company_roles WHERE company_id = :cid AND is_active = 1');
        $staffStmt->execute(['cid' => $companyId]);
        $staffCount = (int) $staffStmt->fetchColumn();

        $alerts = [];
        $today = new DateTimeImmutable('today');
        if ($plant !== null) {
            $licenseFields = [
                'Crusher License' => $plant['crusher_license_expiry'] ?? null,
                'Pollution CTO' => $plant['pollution_cto_expiry'] ?? null,
                'Mining Lease' => $plant['mining_lease_expiry'] ?? null,
            ];
            foreach ($licenseFields as $label => $dateStr) {
                if (!$dateStr || !is_string($dateStr)) {
                    continue;
                }
                $exp = DateTimeImmutable::createFromFormat('Y-m-d', $dateStr);
                if (!$exp) {
                    continue;
                }
                $daysLeft = (int) $today->diff($exp)->format('%r%a');
                if ($daysLeft <= 60) {
                    $alerts[] = [
                        'title' => $label,
                        'expiry' => $dateStr,
                        'days_left' => $daysLeft,
                        'severity' => $daysLeft < 0 ? 'expired' : ($daysLeft <= 15 ? 'critical' : 'warning'),
                    ];
                }
            }
        }
        if ($plantId !== null) {
            $compStmt = $pdo->prepare('SELECT title, expiry_date FROM compliance_documents WHERE company_id = :cid AND plant_id = :pid AND expiry_date IS NOT NULL');
            $compStmt->execute(['cid' => $companyId, 'pid' => $plantId]);
            foreach ($compStmt->fetchAll(PDO::FETCH_ASSOC) as $doc) {
                $exp = DateTimeImmutable::createFromFormat('Y-m-d', (string) $doc['expiry_date']);
                if (!$exp) {
                    continue;
                }
                $daysLeft = (int) $today->diff($exp)->format('%r%a');
                if ($daysLeft <= 60) {
                    $exists = false;
                    foreach ($alerts as $a) {
                        if ($a['title'] === $doc['title'] && $a['expiry'] === $doc['expiry_date']) {
                            $exists = true;
                            break;
                        }
                    }
                    if (!$exists) {
                        $alerts[] = [
                            'title' => (string) $doc['title'],
                            'expiry' => (string) $doc['expiry_date'],
                            'days_left' => $daysLeft,
                            'severity' => $daysLeft < 0 ? 'expired' : ($daysLeft <= 15 ? 'critical' : 'warning'),
                        ];
                    }
                }
            }
        }

        return [
            'business' => $status['business'],
            'plant' => $plant,
            'materials_count' => $materialsCount,
            'machines_count' => $machinesCount,
            'staff_count' => $staffCount,
            'license_alerts' => $alerts,
            'onboarding_completed' => $status['onboarding_completed'],
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function saveStep(RequestContext $context, string $stepKey, array $data, bool $skip = false): array
    {
        $this->requireOnboardingEditRole($context);
        $companyId = $this->requireCompanyId($context);
        $validKeys = array_column(OnboardingRepository::STEPS, 'key');
        if (!in_array($stepKey, $validKeys, true)) {
            throw new ValidationException(['step_key' => 'Invalid onboarding step key.']);
        }

        $isRequired = false;
        foreach (OnboardingRepository::STEPS as $s) {
            if ($s['key'] === $stepKey) {
                $isRequired = $s['required'];
                break;
            }
        }
        if ($skip && $isRequired && $stepKey !== 'welcome' && $stepKey !== 'review') {
            throw new ValidationException(['skip' => 'This step is required and cannot be skipped.']);
        }

        return $this->connection->transaction(function (PDO $pdo) use ($companyId, $context, $stepKey, $data, $skip): array {
            $progress = $this->onboarding->ensureProgress($companyId, $context->userId, $context->plantId);

            if (!$skip) {
                $this->applyStepDomainChanges($pdo, $companyId, $context->plantId, $context->userId, $stepKey, $data);
            }

            $status = $skip ? 'SKIPPED' : 'COMPLETED';
            $this->onboarding->upsertStep($companyId, $stepKey, $status, $data, $context->userId);

            $completed = json_decode((string) ($progress['completed_steps_json'] ?? '[]'), true) ?: [];
            $skipped = json_decode((string) ($progress['skipped_steps_json'] ?? '[]'), true) ?: [];

            if ($skip) {
                if (!in_array($stepKey, $skipped, true)) {
                    $skipped[] = $stepKey;
                }
                $completed = array_values(array_diff($completed, [$stepKey]));
            } else {
                if (!in_array($stepKey, $completed, true)) {
                    $completed[] = $stepKey;
                }
                $skipped = array_values(array_diff($skipped, [$stepKey]));
            }

            $nextStep = $this->resolveNextStep($stepKey);
            $this->onboarding->updateProgress($companyId, [
                'current_step' => $nextStep,
                'status' => ($progress['status'] === 'COMPLETED') ? 'COMPLETED' : 'IN_PROGRESS',
                'completed_steps_json' => json_encode($completed),
                'skipped_steps_json' => json_encode($skipped),
            ]);

            $this->audit->record(
                $pdo,
                $companyId,
                $context->plantId,
                $context->userId,
                $skip ? 'ONBOARDING_STEP_SKIPPED' : 'ONBOARDING_STEP_SAVED',
                'onboarding_step',
                $stepKey,
                null,
                ['step_key' => $stepKey, 'skip' => $skip]
            );

            return $this->getStatus($context);
        });
    }

    /** @return array<string, mixed> */
    public function completeOnboarding(RequestContext $context): array
    {
        $this->requireOnboardingEditRole($context);
        $companyId = $this->requireCompanyId($context);

        return $this->connection->transaction(function (PDO $pdo) use ($companyId, $context): array {
            $progress = $this->onboarding->ensureProgress($companyId, $context->userId, $context->plantId);
            if (($progress['status'] ?? '') === 'COMPLETED') {
                return $this->getStatus($context);
            }

            $this->onboarding->upsertStep($companyId, 'review', 'COMPLETED', ['confirmed' => true], $context->userId);
            $this->onboarding->updateProgress($companyId, [
                'status' => 'COMPLETED',
                'current_step' => 'review',
                'completed_by_user_id' => $context->userId,
                'completed_at' => date('Y-m-d H:i:s'),
            ]);

            $this->audit->record(
                $pdo,
                $companyId,
                $context->plantId,
                $context->userId,
                'ONBOARDING_COMPLETED',
                'onboarding_progress',
                $companyId,
                null,
                ['completed_by' => $context->userId]
            );

            return $this->getStatus($context);
        });
    }

    /** @return list<array<string, mixed>> */
    public function getChecklist(RequestContext $context): array
    {
        $companyId = $this->requireCompanyId($context);
        return $this->onboarding->getChecklist($companyId);
    }

    /** @param array<string, mixed> $data */
    private function applyStepDomainChanges(PDO $pdo, int $companyId, ?int $plantId, int $userId, string $stepKey, array $data): void
    {
        switch ($stepKey) {
            case 'business_type':
                $type = trim((string) ($data['business_type'] ?? ''));
                if ($type === '') {
                    throw new ValidationException(['business_type' => 'Please select a business type.']);
                }
                $ops = [
                    'location_count' => trim((string) ($data['location_count'] ?? 'ONE')),
                    'activities' => is_array($data['activities'] ?? null) ? array_values($data['activities']) : [],
                    'operating_model' => trim((string) ($data['operating_model'] ?? 'MANUFACTURE')),
                    'own_vehicles' => trim((string) ($data['own_vehicles'] ?? 'NO')),
                ];
                $this->onboarding->updateProgress($companyId, [
                    'business_type' => $type,
                    'business_operations_json' => json_encode($ops),
                ]);
                break;

            case 'company_details':
                $name = trim((string) ($data['legal_name'] ?? $data['name'] ?? ''));
                if ($name === '') {
                    throw new ValidationException(['legal_name' => 'Legal business name is required.']);
                }
                $tradeName = trim((string) ($data['trade_name'] ?? '')) ?: $name;
                $legalStructure = trim((string) ($data['legal_structure'] ?? '')) ?: null;
                $otherLegalStructure = trim((string) ($data['other_legal_structure'] ?? '')) ?: null;
                if ($legalStructure === 'OTHER' && $otherLegalStructure === null) {
                    throw new ValidationException(['other_legal_structure' => 'Please specify the legal structure.']);
                }
                $gstStatus = trim((string) ($data['gst_registration_status'] ?? '')) ?: null;
                $gstin = strtoupper(trim((string) ($data['gstin'] ?? '')));
                $pan = strtoupper(trim((string) ($data['pan'] ?? '')));
                $panException = trim((string) ($data['pan_exception_reason'] ?? '')) ?: null;

                if ($gstStatus === 'GST_REGISTERED' && $gstin === '') {
                    throw new ValidationException(['gstin' => 'GSTIN is required when GST Registered is selected.']);
                }
                if ($gstin !== '' && !preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $gstin)) {
                    throw new ValidationException(['gstin' => 'Invalid GSTIN format (must be 15 characters).']);
                }
                if ($pan !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
                    throw new ValidationException(['pan' => 'Invalid PAN format (must be 10 characters, e.g. ABCDE1234F).']);
                }
                if ($gstin !== '' && $pan !== '' && substr($gstin, 2, 10) !== $pan) {
                    throw new ValidationException(['gstin' => 'GSTIN characters 3-12 must match the PAN.']);
                }

                $phone = preg_replace('/\D+/', '', (string) ($data['phone'] ?? '')) ?? '';
                if (array_key_exists('phone', $data) && strlen($phone) < 10) {
                    throw new ValidationException(['phone' => 'A valid 10-digit phone number is required.']);
                }
                $email = trim((string) ($data['email'] ?? ''));
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    throw new ValidationException(['email' => 'Invalid email format.']);
                }
                $financialYear = trim((string) ($data['financial_year'] ?? '2026-27')) ?: '2026-27';
                $stateCode = $gstin !== '' ? substr($gstin, 0, 2) : (trim((string) ($data['state_code'] ?? '')) ?: null);

                $commAddr = is_array($data['communication_address'] ?? null) ? $data['communication_address'] : null;

                $stmt = $pdo->prepare(
                    'UPDATE companies
                     SET legal_name = :name,
                         trade_name = :trade_name,
                         legal_structure = :legal_structure,
                         other_legal_structure = :other_legal_structure,
                         gst_registration_status = :gst_registration_status,
                         gstin = :gstin,
                         pan = :pan,
                         pan_exception_reason = :pan_exception_reason,
                         communication_address_json = :communication_address_json
                     WHERE id = :id'
                );
                $stmt->execute([
                    'name' => $name,
                    'trade_name' => $tradeName,
                    'legal_structure' => $legalStructure,
                    'other_legal_structure' => $otherLegalStructure,
                    'gst_registration_status' => $gstStatus,
                    'gstin' => $gstin !== '' ? $gstin : null,
                    'pan' => $pan !== '' ? $pan : null,
                    'pan_exception_reason' => $panException,
                    'communication_address_json' => $commAddr !== null ? json_encode($commAddr) : null,
                    'id' => $companyId,
                ]);

                $existingProfile = $this->getSettingJson($pdo, $companyId, 0, 'business_profile');
                $profilePayload = [
                    'phone' => $phone !== '' ? $phone : ($existingProfile['phone'] ?? ''),
                    'email' => $email !== '' ? strtolower($email) : ($existingProfile['email'] ?? ''),
                    'financial_year' => $financialYear,
                    'state_code' => $stateCode,
                    'logo_path' => $data['logo_path'] ?? ($existingProfile['logo_path'] ?? null),
                ];
                $this->upsertSettingJson($pdo, $companyId, null, 0, 'business_profile', $profilePayload, $userId);
                break;

            case 'plant_details':
                $plantsInput = $data['plants'] ?? null;
                if (is_array($plantsInput) && $plantsInput !== []) {
                    foreach ($plantsInput as $p) {
                        $pName = trim((string) ($p['name'] ?? ''));
                        $pCode = strtoupper(trim((string) ($p['code'] ?? '')));
                        if ($pName === '' || $pCode === '') {
                            throw new ValidationException(['plants' => 'Each plant requires a name and code.']);
                        }
                        $loc = trim((string) ($p['location_address'] ?? $p['address'] ?? $p['city'] ?? '')) ?: null;
                        $stateCode = trim((string) ($p['state_code'] ?? $p['state'] ?? '')) ?: null;
                        $stmt = $pdo->prepare(
                            'INSERT INTO plants (company_id, name, code, location_address, state_code, weighbridge_unit, is_active)
                             VALUES (:company_id, :name, :code, :loc, :state_code, :wb_unit, 1)
                             ON DUPLICATE KEY UPDATE name = VALUES(name), location_address = VALUES(location_address), state_code = VALUES(state_code)'
                        );
                        $stmt->execute([
                            'company_id' => $companyId,
                            'name' => $pName,
                            'code' => $pCode,
                            'loc' => $loc,
                            'state_code' => $stateCode,
                            'wb_unit' => 'KG',
                        ]);
                    }
                    $resolvedPlantId = $this->getFirstPlantId($pdo, $companyId);
                } else {
                    $plantName = trim((string) ($data['plant_name'] ?? ''));
                    $capacityTph = (float) ($data['capacity_tph'] ?? 0);
                    if ($plantName === '' || $capacityTph <= 0) {
                        throw new ValidationException(['plant_name' => 'Plant name and capacity (TPH > 0) are required.']);
                    }
                    $address = trim((string) ($data['address'] ?? '')) ?: null;
                    $gpsPin = trim((string) ($data['gps_pin'] ?? '')) ?: null;
                    $bizProfile = $this->getSettingJson($pdo, $companyId, 0, 'business_profile');
                    $stateCode = $bizProfile['state_code'] ?? null;

                    $resolvedPlantId = $this->getFirstPlantId($pdo, $companyId);
                    if ($resolvedPlantId !== null) {
                        $pdo->prepare(
                            'UPDATE plants SET name = :name, location_address = :loc, state_code = COALESCE(:sc, state_code) WHERE id = :id AND company_id = :cid'
                        )->execute([
                            'name' => $plantName,
                            'loc' => $address,
                            'sc' => $stateCode,
                            'id' => $resolvedPlantId,
                            'cid' => $companyId,
                        ]);
                    } else {
                        $pdo->prepare(
                            "INSERT INTO plants (company_id, code, name, location_address, state_code, weighbridge_unit, is_active)
                             VALUES (:cid, 'PLT-01', :name, :loc, :sc, 'KG', 1)"
                        )->execute([
                            'cid' => $companyId,
                            'name' => $plantName,
                            'loc' => $address,
                            'sc' => $stateCode,
                        ]);
                        $resolvedPlantId = (int) $pdo->lastInsertId();
                    }

                    $this->onboarding->updateProgress($companyId, ['plant_id' => $resolvedPlantId]);
                    $pdo->prepare('UPDATE user_company_roles SET all_plants = 1 WHERE company_id = :cid AND user_id = :uid AND role_id = 1')
                        ->execute(['cid' => $companyId, 'uid' => $userId]);

                    $crusherExp = trim((string) ($data['crusher_license_expiry'] ?? '')) ?: null;
                    $pollutionExp = trim((string) ($data['pollution_cto_expiry'] ?? '')) ?: null;
                    $miningExp = trim((string) ($data['mining_lease_expiry'] ?? '')) ?: null;

                    $this->upsertSettingJson($pdo, $companyId, $resolvedPlantId, $resolvedPlantId, 'plant_profile', [
                        'capacity_tph' => $capacityTph,
                        'gps_pin' => $gpsPin,
                        'crusher_license_expiry' => $crusherExp,
                        'pollution_cto_expiry' => $pollutionExp,
                        'mining_lease_expiry' => $miningExp,
                    ], $userId);

                    if (is_array($data['machines'] ?? null)) {
                        $pdo->prepare('DELETE FROM machinery WHERE company_id = :cid AND plant_id = :pid')
                            ->execute(['cid' => $companyId, 'pid' => $resolvedPlantId]);
                        $mStmt = $pdo->prepare(
                            "INSERT INTO machinery (company_id, plant_id, machine_code, name, category, make_model, status, is_active)
                             VALUES (:cid, :pid, :mcode, :mname, :cat, :label, 'OPERATIONAL', 1)"
                        );
                        $idx = 1;
                        foreach ($data['machines'] as $m) {
                            $mName = trim((string) ($m['machine_name'] ?? ''));
                            if ($mName === '') {
                                continue;
                            }
                            $mLabel = trim((string) ($m['machine_type'] ?? 'Other')) ?: 'Other';
                            $mStmt->execute([
                                'cid' => $companyId,
                                'pid' => $resolvedPlantId,
                                'mcode' => sprintf('MCH-%02d-%d', $resolvedPlantId, $idx++),
                                'mname' => $mName,
                                'cat' => $this->mapLabelToCategory($mLabel),
                                'label' => $mLabel,
                            ]);
                        }
                    }

                    $licenseDefs = [
                        ['doc_no' => 'ONB-CRUSHER-' . $resolvedPlantId, 'title' => 'Crusher License', 'type' => 'OTHER', 'expiry' => $crusherExp],
                        ['doc_no' => 'ONB-CTO-' . $resolvedPlantId, 'title' => 'Pollution CTO', 'type' => 'CTO', 'expiry' => $pollutionExp],
                        ['doc_no' => 'ONB-MINING-' . $resolvedPlantId, 'title' => 'Mining Lease', 'type' => 'QUARRY_LEASE', 'expiry' => $miningExp],
                    ];
                    foreach ($licenseDefs as $lic) {
                        if ($lic['expiry'] === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $lic['expiry'])) {
                            continue;
                        }
                        $findDoc = $pdo->prepare('SELECT id FROM compliance_documents WHERE company_id = :cid AND plant_id = :pid AND document_number = :dno LIMIT 1');
                        $findDoc->execute(['cid' => $companyId, 'pid' => $resolvedPlantId, 'dno' => $lic['doc_no']]);
                        $existingDocId = $findDoc->fetchColumn();
                        if ($existingDocId !== false) {
                            $pdo->prepare('UPDATE compliance_documents SET expiry_date = :exp, title = :title WHERE id = :id')
                                ->execute(['exp' => $lic['expiry'], 'title' => $lic['title'], 'id' => (int) $existingDocId]);
                        } else {
                            $pdo->prepare(
                                "INSERT INTO compliance_documents (company_id, plant_id, document_type, document_number, title, expiry_date, renewal_status, created_by)
                                 VALUES (:cid, :pid, :dtype, :dno, :title, :exp, 'NONE', :uid)"
                            )->execute([
                                'cid' => $companyId,
                                'pid' => $resolvedPlantId,
                                'dtype' => $lic['type'],
                                'dno' => $lic['doc_no'],
                                'title' => $lic['title'],
                                'exp' => $lic['expiry'],
                                'uid' => $userId,
                            ]);
                        }
                    }
                }
                break;

            case 'products_rates':
                $resolvedPlantId = $plantId ?? $this->getFirstPlantId($pdo, $companyId);
                if (isset($data['diesel_opening_liters']) && $resolvedPlantId !== null) {
                    $diesel = max(0.0, (float) $data['diesel_opening_liters']);
                    $this->upsertSettingJson($pdo, $companyId, $resolvedPlantId, $resolvedPlantId, 'diesel_opening_liters', ['liters' => $diesel], $userId);
                }

                $materials = $data['materials'] ?? null;
                $products = $data['products'] ?? null;
                if (is_array($materials)) {
                    if ($materials === []) {
                        throw new ValidationException(['materials' => 'Please select at least one material.']);
                    }
                    if ($resolvedPlantId !== null) {
                        $pdo->prepare("DELETE FROM opening_stock WHERE company_id = :cid AND plant_id = :pid AND item_name LIKE '%'")
                            ->execute(['cid' => $companyId, 'pid' => $resolvedPlantId]);
                    }
                    $catalogMeta = [];
                    $idx = 1;
                    foreach ($materials as $mat) {
                        $name = trim((string) ($mat['material_name'] ?? ''));
                        if ($name === '') {
                            continue;
                        }
                        $catInput = strtoupper(trim((string) ($mat['category'] ?? 'FINISHED')));
                        $dbCat = $catInput === 'RAW' ? 'RAW_MATERIAL' : 'FINISHED_GOOD';
                        $uiUnit = strtoupper(trim((string) ($mat['primary_unit'] ?? 'MT'))) ?: 'MT';
                        $dbUnit = in_array($uiUnit, ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], true) ? $uiUnit : 'CUM';
                        $conv = max(0.0001, (float) ($mat['conversion_factor'] ?? 1.0));
                        $opening = max(0.0, (float) ($mat['opening_stock'] ?? 0));
                        $sku = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $name) ?: ('MAT-' . $idx));
                        $sku = substr(trim($sku, '-'), 0, 28) ?: ('MAT-' . $idx);
                        $idx++;

                        $pdo->prepare(
                            'INSERT INTO products (company_id, sku, name, category, hsn_code, default_unit, gst_rate_bps, is_active)
                             VALUES (:cid, :sku, :name, :cat, :hsn, :unit, 500, 1)
                             ON DUPLICATE KEY UPDATE name = VALUES(name), category = VALUES(category), default_unit = VALUES(default_unit), is_active = 1'
                        )->execute([
                            'cid' => $companyId,
                            'sku' => $sku,
                            'name' => $name,
                            'cat' => $dbCat,
                            'hsn' => '25171010',
                            'unit' => $dbUnit,
                        ]);

                        $prodIdStmt = $pdo->prepare('SELECT id FROM products WHERE company_id = :cid AND sku = :sku LIMIT 1');
                        $prodIdStmt->execute(['cid' => $companyId, 'sku' => $sku]);
                        $productId = (int) $prodIdStmt->fetchColumn();

                        if ($resolvedPlantId !== null && $productId > 0) {
                            $pdo->prepare(
                                'INSERT INTO opening_stock (company_id, plant_id, product_id, item_name, unit, quantity, rate_paise, total_value_paise, as_of_date, created_by_user_id)
                                 VALUES (:cid, :pid, :prod_id, :iname, :unit, :qty, 0, 0, CURDATE(), :uid)'
                            )->execute([
                                'cid' => $companyId,
                                'pid' => $resolvedPlantId,
                                'prod_id' => $productId,
                                'iname' => $name,
                                'unit' => $uiUnit,
                                'qty' => $opening,
                                'uid' => $userId,
                            ]);

                            $invStmt = $pdo->prepare('SELECT id FROM inventory_items WHERE company_id = :cid AND plant_id = :pid AND product_id = :prod_id AND unit_code = :unit LIMIT 1');
                            $invStmt->execute(['cid' => $companyId, 'pid' => $resolvedPlantId, 'prod_id' => $productId, 'unit' => $dbUnit]);
                            if ($invStmt->fetchColumn() === false) {
                                $pdo->prepare(
                                    'INSERT INTO inventory_items (company_id, plant_id, product_id, unit_code, current_qty, reorder_level_qty)
                                     VALUES (:cid, :pid, :prod_id, :unit, :qty, 50.000)'
                                )->execute([
                                    'cid' => $companyId,
                                    'pid' => $resolvedPlantId,
                                    'prod_id' => $productId,
                                    'unit' => $dbUnit,
                                    'qty' => $opening,
                                ]);
                            }
                        }

                        $catalogMeta[$sku] = [
                            'material_name' => $name,
                            'category' => $catInput === 'RAW' ? 'RAW' : 'FINISHED',
                            'primary_unit' => $uiUnit,
                            'conversion_factor' => $conv,
                            'opening_stock' => $opening,
                        ];
                    }
                    $this->upsertSettingJson($pdo, $companyId, null, 0, 'material_catalog', $catalogMeta, $userId);
                } elseif (is_array($products)) {
                    foreach ($products as $prod) {
                        $name = trim((string) ($prod['name'] ?? ''));
                        $code = strtoupper(trim((string) ($prod['code'] ?? $prod['sku'] ?? '')));
                        if ($name === '' || $code === '') {
                            continue;
                        }
                        $unit = strtoupper(trim((string) ($prod['unit'] ?? $prod['default_unit'] ?? 'MT'))) ?: 'MT';
                        if (!in_array($unit, ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], true)) {
                            $unit = 'MT';
                        }
                        $hsn = trim((string) ($prod['hsn_code'] ?? '25171010')) ?: '25171010';
                        $stmt = $pdo->prepare(
                            'INSERT INTO products (company_id, sku, name, category, hsn_code, default_unit, gst_rate_bps, is_active)
                             VALUES (:company_id, :sku, :name, :cat, :hsn, :unit, 500, 1)
                             ON DUPLICATE KEY UPDATE name = VALUES(name), default_unit = VALUES(default_unit)'
                        );
                        $stmt->execute([
                            'company_id' => $companyId,
                            'sku' => $code,
                            'name' => $name,
                            'cat' => 'FINISHED_GOOD',
                            'hsn' => $hsn,
                            'unit' => $unit,
                        ]);
                    }
                }
                break;

            case 'customers':
                $customers = $data['customers'] ?? [];
                if (is_array($customers)) {
                    foreach ($customers as $c) {
                        $name = trim((string) ($c['name'] ?? ''));
                        if ($name === '') {
                            continue;
                        }
                        $code = trim((string) ($c['code'] ?? '')) ?: ('CUST-' . strtoupper(substr(md5($name . uniqid('', true)), 0, 6)));
                        $stmt = $pdo->prepare(
                            'INSERT IGNORE INTO customers (company_id, name, code, phone, gstin, is_active)
                             VALUES (:company_id, :name, :code, :phone, :gstin, 1)'
                        );
                        $stmt->execute([
                            'company_id' => $companyId,
                            'name' => $name,
                            'code' => $code,
                            'phone' => trim((string) ($c['phone'] ?? '')) ?: null,
                            'gstin' => trim((string) ($c['gstin'] ?? '')) ?: null,
                        ]);
                    }
                }
                break;

            case 'suppliers':
                $suppliers = $data['suppliers'] ?? [];
                if (is_array($suppliers)) {
                    foreach ($suppliers as $s) {
                        $name = trim((string) ($s['name'] ?? ''));
                        if ($name === '') {
                            continue;
                        }
                        $code = trim((string) ($s['code'] ?? '')) ?: ('SUP-' . strtoupper(substr(md5($name . uniqid('', true)), 0, 6)));
                        $stmt = $pdo->prepare(
                            'INSERT IGNORE INTO suppliers (company_id, name, code, phone, gstin, is_active)
                             VALUES (:company_id, :name, :code, :phone, :gstin, 1)'
                        );
                        $stmt->execute([
                            'company_id' => $companyId,
                            'name' => $name,
                            'code' => $code,
                            'phone' => trim((string) ($s['phone'] ?? '')) ?: null,
                            'gstin' => trim((string) ($s['gstin'] ?? '')) ?: null,
                        ]);
                    }
                }
                break;

            case 'employees_users':
                $resolvedPlantId = $plantId ?? $this->getFirstPlantId($pdo, $companyId);
                $staffList = $data['staff'] ?? null;
                if (is_array($staffList)) {
                    foreach ($staffList as $row) {
                        $fullName = trim((string) ($row['full_name'] ?? ''));
                        $mobile = preg_replace('/\D+/', '', (string) ($row['mobile'] ?? '')) ?? '';
                        $password = (string) ($row['password'] ?? '');
                        $roleId = (int) ($row['role_id'] ?? 3);

                        if ($fullName === '' && $mobile === '' && $password === '') {
                            continue;
                        }
                        if ($fullName === '' || strlen($mobile) < 10) {
                            throw new ValidationException(['staff' => 'Each staff entry requires a full name and a 10-digit mobile number.']);
                        }
                        if ($roleId <= 1 || $roleId > 6) {
                            $roleId = 3;
                        }

                        $dupCheck = $pdo->prepare('SELECT id FROM users WHERE phone = :phone LIMIT 1');
                        $dupCheck->execute(['phone' => $mobile]);
                        $existingUid = $dupCheck->fetchColumn();

                        if ($existingUid === false) {
                            if (strlen($password) < 6) {
                                throw new ValidationException(['staff' => "Temporary password for {$fullName} must be at least 6 characters."]);
                            }
                            $staffEmail = 'staff_' . $mobile . '@c' . $companyId . '.sbmstone.local';
                            $pdo->prepare(
                                'INSERT INTO users (email, phone, full_name, password_hash, is_super_admin, is_active)
                                 VALUES (:email, :phone, :name, :hash, 0, 1)'
                            )->execute([
                                'email' => $staffEmail,
                                'phone' => $mobile,
                                'name' => $fullName,
                                'hash' => password_hash($password, PASSWORD_DEFAULT),
                            ]);
                            $staffUserId = (int) $pdo->lastInsertId();
                        } else {
                            $staffUserId = (int) $existingUid;
                        }

                        $ucrCheck = $pdo->prepare('SELECT id FROM user_company_roles WHERE user_id = :uid AND company_id = :cid LIMIT 1');
                        $ucrCheck->execute(['uid' => $staffUserId, 'cid' => $companyId]);
                        if ($ucrCheck->fetchColumn() === false) {
                            $pdo->prepare(
                                'INSERT INTO user_company_roles (user_id, company_id, role_id, all_plants, is_active)
                                 VALUES (:uid, :cid, :rid, 1, 1)'
                            )->execute([
                                'uid' => $staffUserId,
                                'cid' => $companyId,
                                'rid' => $roleId,
                            ]);
                        }

                        if ($resolvedPlantId !== null) {
                            $empCode = 'EMP-' . substr($mobile, -4) . '-' . strtoupper(substr(md5($fullName), 0, 3));
                            $pdo->prepare(
                                "INSERT IGNORE INTO employees (company_id, plant_id, employee_code, full_name, category, designation, phone, wage_type, is_active)
                                 VALUES (:cid, :pid, :ecode, :fname, 'STAFF', 'Staff', :phone, 'MONTHLY', 1)"
                            )->execute([
                                'cid' => $companyId,
                                'pid' => $resolvedPlantId,
                                'ecode' => $empCode,
                                'fname' => $fullName,
                                'phone' => $mobile,
                            ]);
                        }
                    }
                }

                $employees = $data['employees'] ?? [];
                if (is_array($employees) && $resolvedPlantId !== null) {
                    foreach ($employees as $e) {
                        $name = trim((string) ($e['full_name'] ?? $e['name'] ?? ''));
                        if ($name === '') {
                            continue;
                        }
                        $code = trim((string) ($e['employee_code'] ?? $e['code'] ?? '')) ?: ('EMP-' . strtoupper(substr(md5($name . uniqid('', true)), 0, 6)));
                        $stmt = $pdo->prepare(
                            "INSERT IGNORE INTO employees (company_id, plant_id, employee_code, full_name, category, designation, phone, wage_type, is_active)
                             VALUES (:company_id, :plant_id, :ecode, :fname, 'STAFF', :designation, :phone, 'MONTHLY', 1)"
                        );
                        $stmt->execute([
                            'company_id' => $companyId,
                            'plant_id' => $resolvedPlantId,
                            'ecode' => $code,
                            'fname' => $name,
                            'designation' => trim((string) ($e['designation'] ?? 'Operator')) ?: 'Operator',
                            'phone' => trim((string) ($e['phone'] ?? '')) ?: null,
                        ]);
                    }
                }
                break;

            case 'vehicles_weighbridge':
                $resolvedPlantId = $plantId ?? $this->getFirstPlantId($pdo, $companyId);
                $vehicles = $data['vehicles'] ?? [];
                if (is_array($vehicles) && $resolvedPlantId !== null) {
                    foreach ($vehicles as $v) {
                        $reg = trim((string) ($v['registration_no'] ?? $v['registration_number'] ?? ''));
                        if ($reg === '') {
                            continue;
                        }
                        $stmt = $pdo->prepare(
                            "INSERT IGNORE INTO vehicles (company_id, plant_id, registration_no, ownership_type, vehicle_type, is_active)
                             VALUES (:company_id, :plant_id, :reg, 'OWNED', :vtype, 1)"
                        );
                        $stmt->execute([
                            'company_id' => $companyId,
                            'plant_id' => $resolvedPlantId,
                            'reg' => strtoupper($reg),
                            'vtype' => trim((string) ($v['vehicle_type'] ?? 'TIPPER')) ?: 'TIPPER',
                        ]);
                    }
                }

                if (isset($data['com_port']) || isset($data['printer_format']) || isset($data['baud_rate'])) {
                    if ($resolvedPlantId === null) {
                        throw new ValidationException(['plant' => 'Please complete Step 2 (Plant Setup) first.']);
                    }
                    $comPort = trim((string) ($data['com_port'] ?? 'COM3')) ?: 'COM3';
                    $baudRate = max(1200, (int) ($data['baud_rate'] ?? 9600));
                    $cameraIp = trim((string) ($data['camera_ip_url'] ?? ''));
                    $printer = (string) ($data['printer_format'] ?? '80mm_Thermal');
                    if (!in_array($printer, ['80mm_Thermal', 'A5', 'A4'], true)) {
                        $printer = '80mm_Thermal';
                    }
                    $this->upsertSettingJson($pdo, $companyId, $resolvedPlantId, $resolvedPlantId, 'weighbridge_hardware', [
                        'com_port' => $comPort,
                        'baud_rate' => $baudRate,
                        'camera_ip_url' => $cameraIp,
                        'printer_format' => $printer,
                    ], $userId);
                    $wbName = 'Primary Weighbridge (' . $comPort . ')';
                    $wbCode = 'WB-01';
                } else {
                    $wbName = trim((string) ($data['weighbridge_name'] ?? ''));
                    $wbCode = trim((string) ($data['weighbridge_code'] ?? 'WB-01')) ?: 'WB-01';
                }

                if ($wbName !== '' && $resolvedPlantId !== null) {
                    $stmt = $pdo->prepare(
                        'INSERT INTO weighbridges (company_id, plant_id, name, code, capacity_mt, status)
                         VALUES (:company_id, :plant_id, :name, :code, :capacity, :status)
                         ON DUPLICATE KEY UPDATE name = VALUES(name), capacity_mt = VALUES(capacity_mt)'
                    );
                    $stmt->execute([
                        'company_id' => $companyId,
                        'plant_id' => $resolvedPlantId,
                        'name' => $wbName,
                        'code' => strtoupper($wbCode),
                        'capacity' => (float) ($data['weighbridge_capacity_mt'] ?? 60),
                        'status' => 'ACTIVE',
                    ]);
                }
                break;

            case 'opening_stock_balances':
                $resolvedPlantId = $plantId ?? $this->getFirstPlantId($pdo, $companyId);
                $asOf = trim((string) ($data['as_of_date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
                $stocks = $data['opening_stock'] ?? [];
                if (is_array($stocks) && $resolvedPlantId !== null) {
                    foreach ($stocks as $st) {
                        $itemName = trim((string) ($st['item_name'] ?? ''));
                        if ($itemName === '') {
                            continue;
                        }
                        $qty = (float) ($st['quantity'] ?? 0);
                        $ratePaise = (int) round(((float) ($st['rate_inr'] ?? 0)) * 100);
                        $totalPaise = (int) round($qty * $ratePaise);
                        $stmt = $pdo->prepare(
                            'INSERT INTO opening_stock (company_id, plant_id, item_name, unit, quantity, rate_paise, total_value_paise, as_of_date, created_by_user_id)
                             VALUES (:company_id, :plant_id, :item_name, :unit, :qty, :rate, :total, :as_of, :user_id)'
                        );
                        $stmt->execute([
                            'company_id' => $companyId,
                            'plant_id' => $resolvedPlantId,
                            'item_name' => $itemName,
                            'unit' => trim((string) ($st['unit'] ?? 'MT')) ?: 'MT',
                            'qty' => $qty,
                            'rate' => $ratePaise,
                            'total' => $totalPaise,
                            'as_of' => $asOf,
                            'user_id' => $userId,
                        ]);
                    }
                }
                $balances = $data['opening_balances'] ?? [];
                if (is_array($balances)) {
                    foreach ($balances as $bal) {
                        $party = trim((string) ($bal['party_name'] ?? ''));
                        if ($party === '') {
                            continue;
                        }
                        $amountPaise = (int) round(((float) ($bal['amount_inr'] ?? 0)) * 100);
                        $stmt = $pdo->prepare(
                            'INSERT INTO opening_balances (company_id, plant_id, account_type, party_name, amount_paise, balance_side, as_of_date, created_by_user_id)
                             VALUES (:company_id, :plant_id, :acct_type, :party, :amount, :side, :as_of, :user_id)'
                        );
                        $stmt->execute([
                            'company_id' => $companyId,
                            'plant_id' => $resolvedPlantId,
                            'acct_type' => trim((string) ($bal['account_type'] ?? 'CASH')) ?: 'CASH',
                            'party' => $party,
                            'amount' => $amountPaise,
                            'side' => trim((string) ($bal['balance_side'] ?? 'DEBIT')) ?: 'DEBIT',
                            'as_of' => $asOf,
                            'user_id' => $userId,
                        ]);
                    }
                }
                break;

            case 'financial_preferences':
                $gstRate = (float) ($data['default_gst_rate'] ?? 5.0);
                $paymentTerms = trim((string) ($data['default_payment_terms'] ?? 'Net 15 Days')) ?: 'Net 15 Days';
                $bankName = trim((string) ($data['bank_name'] ?? ''));
                $accountNumber = trim((string) ($data['account_number'] ?? ''));
                $ifscCode = strtoupper(trim((string) ($data['ifsc_code'] ?? '')));
                $upiId = trim((string) ($data['upi_id'] ?? ''));

                $this->upsertSettingJson($pdo, $companyId, null, 0, 'billing_bank_profile', [
                    'default_gst_rate' => number_format($gstRate, 2, '.', ''),
                    'default_payment_terms' => $paymentTerms,
                    'bank_name' => $bankName,
                    'account_number' => $accountNumber,
                    'ifsc_code' => $ifscCode,
                    'upi_id' => $upiId,
                ], $userId);

                if (is_array($data['document_series'] ?? null)) {
                    $cleanSeries = [];
                    foreach ($data['document_series'] as $row) {
                        $docType = trim((string) ($row['doc_type'] ?? ''));
                        $prefix = trim((string) ($row['prefix'] ?? ''));
                        $startNo = max(1, (int) ($row['starting_number'] ?? 1));
                        if ($docType !== '' && $prefix !== '') {
                            $cleanSeries[] = [
                                'doc_type' => $docType,
                                'prefix' => $prefix,
                                'starting_number' => $startNo,
                            ];
                        }
                    }
                    $this->upsertSettingJson($pdo, $companyId, null, 0, 'document_series', ['series' => $cleanSeries], $userId);
                } elseif (isset($data['invoice_prefix'])) {
                    $prefix = trim((string) $data['invoice_prefix']) ?: 'INV-';
                    $this->upsertSettingJson($pdo, $companyId, null, 0, 'invoice_prefix', ['prefix' => $prefix], $userId);
                }
                break;

            case 'compliance_documents':
                $docs = $data['documents'] ?? [];
                $resolvedPlantId = $plantId ?? $this->getFirstPlantId($pdo, $companyId);
                $allowedTypes = ['CTO', 'CTE', 'QUARRY_LEASE', 'EXPLOSIVES', 'WEIGHBRIDGE_STAMPING', 'POLLUTION_CHECK', 'INSURANCE', 'OTHER'];
                if (is_array($docs) && $resolvedPlantId !== null) {
                    foreach ($docs as $d) {
                        $title = trim((string) ($d['title'] ?? ''));
                        $expiry = trim((string) ($d['expiry_date'] ?? ''));
                        if ($title === '' || $expiry === '') {
                            continue;
                        }
                        $rawType = strtoupper(trim((string) ($d['document_type'] ?? 'CTO')));
                        $dtype = in_array($rawType, $allowedTypes, true) ? $rawType : ($rawType === 'POLLUTION_CTO' ? 'CTO' : 'OTHER');
                        $dnum = trim((string) ($d['document_number'] ?? '')) ?: ('DOC-' . strtoupper(substr(md5($title . uniqid('', true)), 0, 6)));
                        $stmt = $pdo->prepare(
                            "INSERT INTO compliance_documents (company_id, plant_id, document_type, document_number, title, expiry_date, renewal_status, created_by)
                             VALUES (:company_id, :plant_id, :dtype, :dnum, :title, :expiry, 'NONE', :uid)"
                        );
                        $stmt->execute([
                            'company_id' => $companyId,
                            'plant_id' => $resolvedPlantId,
                            'dtype' => $dtype,
                            'dnum' => $dnum,
                            'title' => $title,
                            'expiry' => $expiry,
                            'uid' => $userId,
                        ]);
                    }
                }
                break;
        }
    }

    /** @return array<string, mixed> */
    private function getSettingJson(PDO $pdo, int $companyId, int $scopePlantId, string $key): array
    {
        $stmt = $pdo->prepare(
            'SELECT setting_value_json FROM company_settings WHERE company_id = :cid AND scope_plant_id = :spid AND setting_key = :skey LIMIT 1'
        );
        $stmt->execute(['cid' => $companyId, 'spid' => $scopePlantId, 'skey' => $key]);
        $raw = $stmt->fetchColumn();
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string, mixed> $value */
    private function upsertSettingJson(PDO $pdo, int $companyId, ?int $plantId, int $scopePlantId, string $key, array $value, int $userId): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO company_settings (company_id, plant_id, scope_plant_id, setting_key, setting_value_json, updated_by_user_id)
             VALUES (:cid, :pid, :spid, :skey, :sval, :uid)
             ON DUPLICATE KEY UPDATE
                plant_id = VALUES(plant_id),
                setting_value_json = VALUES(setting_value_json),
                updated_by_user_id = VALUES(updated_by_user_id)'
        );
        $stmt->execute([
            'cid' => $companyId,
            'pid' => $plantId,
            'spid' => $scopePlantId,
            'skey' => $key,
            'sval' => json_encode($value, JSON_UNESCAPED_UNICODE),
            'uid' => $userId,
        ]);
    }

    /**
     * @param array<string, mixed> $materialPrefs
     * @return list<array<string, mixed>>
     */
    private function hydrateWizardMaterials(PDO $pdo, int $companyId, ?int $plantId, array $materialPrefs): array
    {
        if ($materialPrefs !== []) {
            return array_values($materialPrefs);
        }

        $stmt = $pdo->prepare('SELECT id, sku, name, category, default_unit FROM products WHERE company_id = :cid AND is_active = 1 ORDER BY id ASC');
        $stmt->execute(['cid' => $companyId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows === []) {
            return [];
        }

        $stockMap = [];
        if ($plantId !== null) {
            $sStmt = $pdo->prepare('SELECT product_id, quantity FROM opening_stock WHERE company_id = :cid AND plant_id = :pid');
            $sStmt->execute(['cid' => $companyId, 'pid' => $plantId]);
            foreach ($sStmt->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
                $stockMap[(int) $sRow['product_id']] = (float) $sRow['quantity'];
            }
        }

        $result = [];
        foreach ($rows as $r) {
            $result[] = [
                'material_name' => $r['name'],
                'category' => ($r['category'] === 'RAW_MATERIAL') ? 'RAW' : 'FINISHED',
                'primary_unit' => $r['default_unit'],
                'conversion_factor' => 1.0,
                'opening_stock' => $stockMap[(int) $r['id']] ?? 0,
            ];
        }
        return $result;
    }

    private function mapLabelToCategory(string $label): string
    {
        return match ($label) {
            'Jaw Crusher' => 'JAW_CRUSHER',
            'Cone Crusher' => 'CONE_CRUSHER',
            'VSI' => 'VSI',
            'Vibrating Screen' => 'VIBRATING_SCREEN',
            'DG Set' => 'DG_SET',
            default => 'OTHER',
        };
    }

    private function mapCategoryToLabel(string $category): string
    {
        return match ($category) {
            'JAW_CRUSHER' => 'Jaw Crusher',
            'CONE_CRUSHER' => 'Cone Crusher',
            'VSI' => 'VSI',
            'VIBRATING_SCREEN' => 'Vibrating Screen',
            'DG_SET' => 'DG Set',
            default => 'Other',
        };
    }

    private function getFirstPlantId(PDO $pdo, int $companyId): ?int
    {
        $stmt = $pdo->prepare('SELECT id FROM plants WHERE company_id = :company_id ORDER BY id ASC LIMIT 1');
        $stmt->execute(['company_id' => $companyId]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    private function resolveNextStep(string $currentKey): string
    {
        $steps = OnboardingRepository::STEPS;
        foreach ($steps as $idx => $s) {
            if ($s['key'] === $currentKey && isset($steps[$idx + 1])) {
                return $steps[$idx + 1]['key'];
            }
        }
        return 'review';
    }

    private function requireCompanyId(RequestContext $context): int
    {
        if ($context->companyId === null || $context->companyId <= 0) {
            throw new ApiException('FORBIDDEN', 'Active company context is required for onboarding.', 403);
        }
        return $context->companyId;
    }

    private function requireOnboardingEditRole(RequestContext $context): void
    {
        $allowedRoles = ['OWNER', 'COMPANY_OWNER', 'BUSINESS_SUPER_ADMIN', 'SUPER_ADMIN'];
        if (!$context->isSuperAdmin && !in_array($context->roleCode, $allowedRoles, true)) {
            throw new ApiException(
                'FORBIDDEN',
                'Only the Business Super Admin / Company Owner can modify business onboarding.',
                403
            );
        }
    }
}
