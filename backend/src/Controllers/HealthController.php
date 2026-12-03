<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Config;
use App\Database\Connection;
use App\Http\Request;
use App\Http\Response;
use Throwable;

/**
 * Provides local environment and database connectivity health checks.
 */
final class HealthController
{
    public function __construct(private readonly Config $config)
    {
    }

    public function health(Request $request): void
    {
        $dbStatus = 'disconnected';
        $dbVersion = null;
        $migrationsApplied = 0;

        try {
            $connection = new Connection($this->config->get('database', []));
            $pdo = $connection->getPdo();
            $dbVersion = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $dbStatus = 'connected';

            $tableExists = $pdo->query("SHOW TABLES LIKE 'schema_migrations'")->fetchColumn();
            if ($tableExists !== false) {
                $migrationsApplied = (int) $pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn();
            }
        } catch (Throwable) {
            $dbStatus = 'unavailable';
        }

        Response::json([
            'service' => 'sbm-stone-api',
            'status' => $dbStatus === 'connected' ? 'healthy' : 'degraded',
            'environment' => $this->config->get('app.env', 'local'),
            'php_version' => PHP_VERSION,
            'database' => [
                'status' => $dbStatus,
                'server_version' => $dbVersion,
                'migrations_applied' => $migrationsApplied,
            ],
        ], 200, $request->requestId);
    }

    public function info(Request $request): void
    {
        Response::json([
            'name' => $this->config->get('app.name', 'SBM Stone ERP'),
            'api_version' => 'v1',
            'phase' => 'Phase 1 — Local Environment & Project Foundation',
            'timezone' => $this->config->get('app.timezone', 'Asia/Kolkata'),
        ], 200, $request->requestId);
    }
}
