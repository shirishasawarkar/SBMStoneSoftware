<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\SettingsRepository;
use App\Services\AdminService;
use App\Validators\AdminValidator;

final class SettingsController
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly AdminService $service,
        private readonly AdminValidator $validator
    ) {
    }

    public function index(Request $request): void
    {
        $rawPlant = $request->queryParam('plant_id');
        $plantId = $rawPlant !== null && $rawPlant !== '' ? (int) $rawPlant : null;
        $rows = $this->settings->getForScope((int) $request->context->companyId, $plantId);
        Response::json(['plant_id' => $plantId, 'settings' => $rows], 200, $request->requestId);
    }

    public function update(Request $request): void
    {
        $data = $this->validator->validateSettings($request->body);
        $updated = $this->service->updateSettings($request->context, $data['plant_id'], $data['settings']);
        Response::json(['plant_id' => $data['plant_id'], 'settings' => $updated], 200, $request->requestId);
    }
}
