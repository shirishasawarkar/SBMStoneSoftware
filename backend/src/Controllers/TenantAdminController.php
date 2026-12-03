<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Services\QuotaEnforcementService;
use App\Services\TenantProvisioningService;

final class TenantAdminController
{
    public function __construct(
        private readonly TenantProvisioningService $provisioning,
        private readonly QuotaEnforcementService $quota
    ) {
    }

    public function tenants(Request $request): void
    {
        Response::json($this->provisioning->listTenants(), 200, $request->requestId);
    }

    public function provision(Request $request): void
    {
        $res = $this->provisioning->provisionTenant($request->context->userId, $request->body);
        Response::json($res, 201, $request->requestId);
    }

    public function updateStatus(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $status = (string) ($request->body['tenant_status'] ?? '');
        $res = $this->provisioning->updateTenantStatus($request->context->userId, $id, $status);
        Response::json($res, 200, $request->requestId);
    }

    public function plans(Request $request): void
    {
        Response::json($this->provisioning->listPlans(), 200, $request->requestId);
    }

    public function changePlan(Request $request): void
    {
        $id = (int) $request->param('id', '0');
        $planId = (int) ($request->body['plan_id'] ?? 0);
        $ref = isset($request->body['reference']) ? (string) $request->body['reference'] : null;
        $res = $this->provisioning->changePlan($request->context->userId, $id, $planId, $ref);
        Response::json($res, 200, $request->requestId);
    }

    public function currentSubscription(Request $request): void
    {
        $companyId = (int) $request->context->companyId;
        Response::json($this->quota->getCompanyQuotaSummary($companyId), 200, $request->requestId);
    }
}
