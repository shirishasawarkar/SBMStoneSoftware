<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ValidationException;
use App\Http\Request;
use App\Http\Response;
use App\Security\SessionManager;
use App\Services\OnboardingService;

/**
 * HTTP endpoints for Guided Business Onboarding Wizard.
 */
final class OnboardingController
{
    public function __construct(
        private readonly OnboardingService $onboarding,
        private readonly ?SessionManager $session = null
    ) {
    }

    public function status(Request $request): void
    {
        $payload = $this->onboarding->getStatus($request->context);
        Response::json($payload, 200, $request->requestId);
    }

    public function saveStep(Request $request): void
    {
        $stepKey = trim((string) ($request->body['step_key'] ?? ''));
        $rawData = $request->body['data'] ?? null;
        if (is_array($rawData)) {
            $data = $rawData;
        } elseif (is_string($rawData) && trim($rawData) !== '') {
            $decoded = json_decode($rawData, true);
            $data = is_array($decoded) ? $decoded : [];
        } else {
            // Allow flat form-data fields (e.g., Step 1 multipart FormData with logo)
            $data = $request->body;
            unset($data['step_key'], $data['skip']);
        }

        if (!empty($_FILES['logo']['tmp_name']) && (int) ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $data['logo_path'] = $this->handleLogoUpload((int) $request->context->companyId);
        }

        $skip = filter_var($request->body['skip'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $payload = $this->onboarding->saveStep($request->context, $stepKey, $data, $skip);

        if ($this->session !== null && isset($payload['plant']['id']) && $this->session->getPlantId() === null) {
            $this->session->setContext($request->context->companyId, (int) $payload['plant']['id']);
        }

        Response::json($payload, 200, $request->requestId);
    }

    public function complete(Request $request): void
    {
        $payload = $this->onboarding->completeOnboarding($request->context);
        Response::json($payload, 200, $request->requestId);
    }

    public function checklist(Request $request): void
    {
        $items = $this->onboarding->getChecklist($request->context);
        Response::json(['checklist' => $items], 200, $request->requestId);
    }

    public function dashboardSummary(Request $request): void
    {
        $payload = $this->onboarding->getDashboardSummary($request->context);
        Response::json($payload, 200, $request->requestId);
    }

    private function handleLogoUpload(int $companyId): string
    {
        $allowedMime = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
        $tmpPath = (string) $_FILES['logo']['tmp_name'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (!isset($allowedMime[$mime])) {
            throw new ValidationException(['logo' => 'Logo must be PNG, JPG, or WEBP.']);
        }
        if ((int) ($_FILES['logo']['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new ValidationException(['logo' => 'Logo size must be under 2 MB.']);
        }

        $uploadDir = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $filename = 'logo_comp_' . $companyId . '_' . time() . '.' . $allowedMime[$mime];
        $dest = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($tmpPath, $dest)) {
            throw new ValidationException(['logo' => 'Failed to save uploaded logo.']);
        }

        return '/uploads/' . $filename;
    }
}
