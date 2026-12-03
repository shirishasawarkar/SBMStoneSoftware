<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Config;
use App\Http\Request;
use App\Http\Response;

/**
 * Exposes public UI shell bootstrap metadata (no tenant or sensitive data).
 */
final class MetaController
{
    public function __construct(private readonly Config $config)
    {
    }

    public function uiBootstrap(Request $request): void
    {
        Response::json([
            'app_name' => $this->config->get('app.name', 'SBM Stone ERP'),
            'api_version' => 'v1',
            'environment' => $this->config->get('app.env', 'local'),
            'timezone' => $this->config->get('app.timezone', 'Asia/Kolkata'),
            'defaults' => [
                'currency_code' => 'INR',
                'currency_symbol' => '₹',
                'weighbridge_unit' => 'KG',
            ],
            'phase' => [
                'current' => 17,
                'label' => 'Phase 17 — Testing, Security & Release Ready',
                'auth_enabled' => true,
                'ai_assistant_enabled' => filter_var($_ENV['AI_ASSISTANT_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOLEAN),
            ],
        ], 200, $request->requestId);
    }
}
