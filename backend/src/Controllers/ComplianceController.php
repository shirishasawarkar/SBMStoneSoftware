<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\ComplianceRepository;
use App\Services\ComplianceService;
use App\Validators\ComplianceValidator;

final class ComplianceController
{
    public function __construct(
        private readonly ComplianceRepository $repo,
        private readonly ComplianceService $service,
        private readonly ComplianceValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $ctx = $request->context;
        $page = max(1, (int) ($request->queryParam('page', '1') ?? '1'));
        $perPage = min(200, max(1, (int) ($request->queryParam('per_page', '25') ?? '25')));
        $res = $this->repo->listDocuments((int) $ctx->companyId, (int) $ctx->plantId, $page, $perPage);
        $items = array_map(
            fn (array $doc): array => $this->service->decorateDocument($doc, (int) $ctx->companyId),
            $res['items']
        );
        Response::json($items, 200, $request->requestId, ['pagination' => $res['pagination']]);
    }

    public function store(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validateDocumentCreate($request->body);
        $created = $this->service->createDocument((int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($created, 201, $request->requestId);
    }

    public function updateRenewalStatus(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');
        $data = $this->validator->validateRenewalStatus($request->body);
        $updated = $this->service->updateRenewalStatus($id, (int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $data);
        Response::json($updated, 200, $request->requestId);
    }

    public function uploadFile(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');

        if (isset($_FILES['file']['tmp_name']) && is_uploaded_file((string) $_FILES['file']['tmp_name'])) {
            $bytes = (string) file_get_contents((string) $_FILES['file']['tmp_name']);
            $name = (string) ($_FILES['file']['name'] ?? 'upload.pdf');
        } else {
            $b64 = (string) ($request->body['file_base64'] ?? '');
            if ($b64 === '') {
                throw new ApiException('FILE_REQUIRED', 'Provide multipart file or base64 file_base64 payload.', 422);
            }
            $bytes = base64_decode($b64, true);
            if ($bytes === false) {
                throw new ApiException('INVALID_FILE_ENCODING', 'Invalid base64 payload.', 422);
            }
            $name = (string) ($request->body['file_name'] ?? 'upload.pdf');
        }

        $updated = $this->service->attachFileBytes($id, (int) $ctx->companyId, (int) $ctx->plantId, $ctx->userId, $name, $bytes);
        Response::json($updated, 200, $request->requestId);
    }

    public function downloadFile(Request $request): void
    {
        $ctx = $request->context;
        $id = (int) $request->param('id', '0');
        $file = $this->service->readDocumentFile($id, (int) $ctx->companyId, (int) $ctx->plantId);

        Response::$lastStatusCode = 200;
        if (!headers_sent()) {
            http_response_code(200);
            header('Content-Type: ' . $file['mime']);
            header('Content-Disposition: attachment; filename="' . str_replace('"', '', $file['name']) . '"');
            header('Content-Length: ' . strlen($file['bytes']));
            header('X-Content-Type-Options: nosniff');
        }
        echo $file['bytes'];
    }

    public function rules(Request $request): void
    {
        $ctx = $request->context;
        Response::json($this->repo->listRules((int) $ctx->companyId), 200, $request->requestId);
    }

    public function storeRule(Request $request): void
    {
        $ctx = $request->context;
        $data = $this->validator->validateRule($request->body);
        $rules = $this->service->upsertRule((int) $ctx->companyId, $ctx->userId, $data);
        Response::json($rules, 201, $request->requestId);
    }
}
