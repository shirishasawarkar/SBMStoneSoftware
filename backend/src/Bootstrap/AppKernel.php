<?php

declare(strict_types=1);

namespace App\Bootstrap;

use App\Config\Config;
use App\Controllers\AdvanceController;
use App\Controllers\BackupController;
use App\Controllers\AiAssistantController;
use App\Controllers\AttendanceController;
use App\Controllers\AuthController;
use App\Controllers\BookingController;
use App\Controllers\CompanyController;
use App\Controllers\ComplianceController;
use App\Controllers\CreditDebitNoteController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\DispatchController;
use App\Controllers\DriverController;
use App\Controllers\EmployeeController;
use App\Controllers\FleetFuelController;
use App\Controllers\HealthController;
use App\Controllers\InventoryController;
use App\Controllers\InvoiceController;
use App\Controllers\LedgerController;
use App\Controllers\MachineryController;
use App\Controllers\MaintenanceController;
use App\Controllers\MetaController;
use App\Controllers\NotificationController;
use App\Controllers\PaymentController;
use App\Controllers\PayrollController;
use App\Controllers\PlantController;
use App\Controllers\ProductController;
use App\Controllers\ProductionController;
use App\Controllers\ProductRateController;
use App\Controllers\QuotationController;
use App\Controllers\ReportController;
use App\Controllers\RoleController;
use App\Controllers\SalesOrderController;
use App\Controllers\SettingsController;
use App\Controllers\StockAdjustmentController;
use App\Controllers\SupplierBillController;
use App\Controllers\SupplierController;
use App\Controllers\TenantAdminController;
use App\Controllers\UserController;
use App\Controllers\VehicleController;
use App\Controllers\WeighbridgeController;
use App\Database\Connection;
use App\Exceptions\ApiException;
use App\Http\CorsMiddleware;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Infrastructure\DisabledAiProvider;
use App\Infrastructure\FileLogger;
use App\Infrastructure\HttpAiProvider;
use App\Infrastructure\LocalFilesystemStorage;
use App\Infrastructure\LocalLogMailer;
use App\Infrastructure\LocalLogSmsProvider;
use App\Infrastructure\LocalManualBillingGateway;
use App\Infrastructure\SmtpMailer;
use App\Middleware\AuthMiddleware;
use App\Middleware\CompanyPlantScopeMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\IdempotencyMiddleware;
use App\Middleware\RbacMiddleware;
use App\Repositories\AccountingRepository;
use App\Repositories\CommercialRepository;
use App\Repositories\CompanyRepository;
use App\Repositories\ComplianceRepository;
use App\Repositories\HrRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\MachineryRepository;
use App\Repositories\MasterRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\OperationsRepository;
use App\Repositories\PlantRepository;
use App\Repositories\RbacRepository;
use App\Repositories\ReportRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserAdminRepository;
use App\Repositories\UserRepository;
use App\Security\SessionManager;
use App\Services\AdminService;
use App\Services\AssistantToolRegistry;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\AuthService;
use App\Services\CommercialService;
use App\Services\ComplianceService;
use App\Services\DispatchService;
use App\Services\IdempotencyService;
use App\Services\InventoryLedgerService;
use App\Services\InvoiceService;
use App\Services\MaintenanceService;
use App\Services\MasterService;
use App\Services\OutstandingService;
use App\Services\PaymentAllocationService;
use App\Services\PayrollService;
use App\Services\ProductionService;
use App\Services\QuotaEnforcementService;
use App\Services\RateResolutionService;
use App\Services\ReminderRunnerService;
use App\Services\TenantProvisioningService;
use App\Services\WeighbridgeService;
use App\Validators\AccountingValidator;
use App\Validators\AdminValidator;
use App\Validators\AuthValidator;
use App\Validators\CommercialValidator;
use App\Validators\ComplianceValidator;
use App\Validators\HrValidator;
use App\Validators\InventoryValidator;
use App\Validators\MachineryValidator;
use App\Validators\MasterValidator;
use App\Validators\OperationsValidator;
use Throwable;

/**
 * Central application wiring for HTTP runtime and automated integration tests.
 */
final class AppKernel
{
    public readonly Config $config;
    public readonly Connection $connection;
    public readonly SessionManager $session;
    public readonly FileLogger $logger;
    public readonly Router $router;
    public ReminderRunnerService $reminderRunner;

    public function __construct(private readonly string $backendRoot)
    {
        EnvLoader::load($backendRoot . '/.env');
        $this->config = new Config($backendRoot . '/config');
        date_default_timezone_set((string) $this->config->get('app.timezone', 'Asia/Kolkata'));

        $this->connection = new Connection($this->config->get('database', []));
        $this->session = new SessionManager($this->config->get('app.session', []));
        $this->logger = new FileLogger($backendRoot . '/storage/logs/app.log');
        $this->router = new Router();

        $this->configureSecurityPipeline();
        $this->registerRoutes();
    }

    public function handle(Request $request): void
    {
        try {
            $cors = new CorsMiddleware($this->config->get('cors', []));
            if ($cors->handle($request)) {
                return;
            }

            $this->router->dispatch($request);
        } catch (Throwable $e) {
            $this->handleException($e, $request->requestId);
        }
    }

    public function handleException(Throwable $e, string $requestId): void
    {
        if ($e instanceof ApiException) {
            Response::error(
                $e->getErrorCode(),
                $e->getMessage(),
                $e->getStatusCode(),
                $e->getDetails(),
                $requestId
            );
            return;
        }

        $this->logger->error($e->getMessage(), [
            'request_id' => $requestId,
            'exception' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        $isDebug = (bool) $this->config->get('app.debug', false);
        $details = $isDebug ? ['exception' => get_class($e), 'message' => $e->getMessage()] : null;

        Response::error(
            'INTERNAL_ERROR',
            'An unexpected server error occurred.',
            500,
            $details,
            $requestId
        );
    }

    private function configureSecurityPipeline(): void
    {
        $userRepo = new UserRepository($this->connection);
        $rbacRepo = new RbacRepository($this->connection);
        $authMiddleware = new AuthMiddleware($this->session, $userRepo);
        $csrfMiddleware = new CsrfMiddleware($this->session);
        $scopeMiddleware = new CompanyPlantScopeMiddleware($this->session, $rbacRepo);
        $rbacMiddleware = new RbacMiddleware();
        $idempotencyMiddleware = new IdempotencyMiddleware(new IdempotencyService($this->connection));

        $this->router->setGuard(static function (Request $request, array $options, callable $handler) use (
            $authMiddleware,
            $csrfMiddleware,
            $scopeMiddleware,
            $rbacMiddleware,
            $idempotencyMiddleware
        ): void {
            $requireAuth = (bool) ($options['auth'] ?? false);
            $requireCsrf = (bool) ($options['csrf'] ?? $requireAuth);

            if ($requireAuth) {
                $user = $authMiddleware->authenticate();
                if ($requireCsrf) {
                    $csrfMiddleware->verify($request);
                }

                $requireCompany = (bool) ($options['require_company'] ?? false);
                $requirePlant = (bool) ($options['require_plant'] ?? false);
                $context = $scopeMiddleware->resolve($request, $user, $requireCompany, $requirePlant);
                $request->context = $context;

                if (!empty($options['super_admin'])) {
                    $rbacMiddleware->requireSuperAdmin($context);
                }
                if (!empty($options['permission'])) {
                    $rbacMiddleware->requirePermission($context, (string) $options['permission']);
                }
            } elseif (!empty($options['csrf'])) {
                $csrfMiddleware->verify($request);
            }

            if (!empty($options['idempotent'])) {
                $requireKey = (bool) ($options['require_idempotency_key'] ?? true);
                $idempotencyMiddleware->handle($request, $handler, $requireKey);
                return;
            }

            $handler($request);
        });
    }

    private function registerRoutes(): void
    {
        $healthController = new HealthController($this->config);
        $metaController = new MetaController($this->config);

        $userRepo = new UserRepository($this->connection);
        $rbacRepo = new RbacRepository($this->connection);
        $auditService = new AuditService();
        $authService = new AuthService(
            $this->connection,
            $userRepo,
            $rbacRepo,
            $this->session,
            $auditService
        );
        $authController = new AuthController($authService, new AuthValidator(), $this->session);

        // Public health & bootstrap routes
        $this->router->get('/v1/health', [$healthController, 'health']);
        $this->router->get('/v1/info', [$healthController, 'info']);
        $this->router->get('/v1/meta/ui-bootstrap', [$metaController, 'uiBootstrap']);

        // Auth routes (Phase 3)
        $this->router->get('/v1/auth/csrf', [$authController, 'csrf']);
        $this->router->post('/v1/auth/register', [$authController, 'register']);
        $this->router->post('/v1/auth/login', [$authController, 'login']);
        $this->router->post('/v1/auth/logout', [$authController, 'logout'], ['auth' => true, 'csrf' => true]);
        $this->router->get('/v1/auth/me', [$authController, 'me'], ['auth' => true]);
        $this->router->post('/v1/auth/switch-context', [$authController, 'switchContext'], [
            'auth' => true,
            'csrf' => true,
        ]);

        // Phase 4: Companies, Plants, Users, Roles & Settings
        $companyRepo = new CompanyRepository($this->connection);
        $plantRepo = new PlantRepository($this->connection);
        $userAdminRepo = new UserAdminRepository($this->connection);
        $settingsRepo = new SettingsRepository($this->connection);
        $quotaService = new QuotaEnforcementService($this->connection);
        $adminService = new AdminService(
            $this->connection,
            $companyRepo,
            $plantRepo,
            $userRepo,
            $userAdminRepo,
            $settingsRepo,
            $auditService,
            $quotaService
        );
        $adminValidator = new AdminValidator();

        $companyController = new CompanyController($companyRepo, $adminService, $adminValidator);
        $plantController = new PlantController($plantRepo, $adminService, $adminValidator);
        $userController = new UserController($userAdminRepo, $adminService, $adminValidator);
        $roleController = new RoleController($userAdminRepo, $this->connection, $auditService);
        $settingsController = new SettingsController($settingsRepo, $adminService, $adminValidator);

        $this->router->get('/v1/companies', [$companyController, 'index'], ['auth' => true]);
        $this->router->post('/v1/companies', [$companyController, 'store'], ['auth' => true, 'csrf' => true, 'super_admin' => true]);
        $this->router->put('/v1/companies/{id}', [$companyController, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'company.manage']);

        $this->router->get('/v1/plants', [$plantController, 'index'], ['auth' => true, 'require_company' => true]);
        $this->router->post('/v1/plants', [$plantController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'plant.manage']);
        $this->router->put('/v1/plants/{id}', [$plantController, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'plant.manage']);

        $this->router->get('/v1/users', [$userController, 'index'], ['auth' => true, 'require_company' => true, 'permission' => 'user.manage']);
        $this->router->post('/v1/users', [$userController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'user.manage']);
        $this->router->put('/v1/users/{id}', [$userController, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'user.manage']);

        $this->router->get('/v1/roles', [$roleController, 'index'], ['auth' => true, 'require_company' => true, 'permission' => 'user.manage']);
        $this->router->get('/v1/permissions', [$roleController, 'permissions'], ['auth' => true, 'require_company' => true, 'permission' => 'user.manage']);
        $this->router->put('/v1/roles/{id}/permissions', [$roleController, 'updatePermissions'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'user.manage']);

        $this->router->get('/v1/settings', [$settingsController, 'index'], ['auth' => true, 'require_company' => true]);
        $this->router->put('/v1/settings', [$settingsController, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'settings.manage']);

        // 3-File Rotating Backup (A, B, C)
        $backupService = new BackupService($this->connection, $auditService);
        $backupController = new BackupController($backupService);
        $this->router->get('/v1/backups/status', [$backupController, 'status'], ['auth' => true, 'require_company' => true]);
        $this->router->post('/v1/backups/rotate', [$backupController, 'rotate'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'settings.manage']);
        $this->router->get('/v1/backups/download/{slot}', [$backupController, 'download'], ['auth' => true, 'require_company' => true, 'permission' => 'settings.manage']);

        // Phase 5: Customers, Suppliers, Products & Rate History
        $masterRepo = new MasterRepository($this->connection);
        $masterService = new MasterService($this->connection, $masterRepo, $plantRepo, $auditService);
        $rateResolver = new RateResolutionService($masterRepo);
        $masterValidator = new MasterValidator();

        $customerController = new CustomerController($masterRepo, $masterService, $masterValidator);
        $supplierController = new SupplierController($masterRepo, $masterService, $masterValidator);
        $productController = new ProductController($masterRepo, $masterService, $masterValidator);
        $rateController = new ProductRateController($masterRepo, $masterService, $rateResolver, $masterValidator);

        $this->router->get('/v1/customers', [$customerController, 'index'], ['auth' => true, 'require_company' => true, 'permission' => 'master.view']);
        $this->router->post('/v1/customers', [$customerController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'master.manage']);
        $this->router->put('/v1/customers/{id}', [$customerController, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'master.manage']);

        $this->router->get('/v1/suppliers', [$supplierController, 'index'], ['auth' => true, 'require_company' => true, 'permission' => 'master.view']);
        $this->router->post('/v1/suppliers', [$supplierController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'master.manage']);
        $this->router->put('/v1/suppliers/{id}', [$supplierController, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'master.manage']);

        $this->router->get('/v1/products', [$productController, 'index'], ['auth' => true, 'require_company' => true, 'permission' => 'master.view']);
        $this->router->post('/v1/products', [$productController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'master.manage']);
        $this->router->put('/v1/products/{id}', [$productController, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'master.manage']);

        $this->router->get('/v1/product-rates', [$rateController, 'index'], ['auth' => true, 'require_company' => true, 'permission' => 'master.view']);
        $this->router->post('/v1/product-rates', [$rateController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'rates.manage']);
        $this->router->get('/v1/product-rates/resolve', [$rateController, 'resolve'], ['auth' => true, 'require_company' => true, 'permission' => 'master.view']);

        // Phase 6: Quotations, Bookings, Sales Orders & Customer Advances
        $commercialRepo = new CommercialRepository($this->connection);
        $commercialService = new CommercialService($this->connection, $commercialRepo, $masterRepo, $auditService);
        $commercialValidator = new CommercialValidator();

        $quotationController = new QuotationController($commercialRepo, $commercialService, $commercialValidator);
        $bookingController = new BookingController($commercialRepo, $commercialService, $commercialValidator);
        $salesOrderController = new SalesOrderController($commercialRepo, $commercialService, $commercialValidator);
        $advanceController = new AdvanceController($commercialRepo, $commercialService, $commercialValidator);

        $this->router->get('/v1/quotations', [$quotationController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'quotation.view']);
        $this->router->post('/v1/quotations', [$quotationController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'quotation.manage']);
        $this->router->post('/v1/quotations/{id}/status', [$quotationController, 'updateStatus'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'quotation.manage']);
        $this->router->post('/v1/quotations/{id}/convert-booking', [$quotationController, 'convertToBooking'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'booking.manage']);

        $this->router->get('/v1/bookings', [$bookingController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'booking.view']);
        $this->router->post('/v1/bookings', [$bookingController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'booking.manage']);
        $this->router->post('/v1/bookings/{id}/cancel', [$bookingController, 'cancel'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'booking.cancel']);

        $this->router->get('/v1/sales-orders', [$salesOrderController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'booking.view']);
        $this->router->post('/v1/sales-orders', [$salesOrderController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'booking.manage']);

        $this->router->get('/v1/advances', [$advanceController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'advance.view']);
        $this->router->post('/v1/advances', [$advanceController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'advance.create', 'idempotent' => true]);

        // Phase 7: Vehicles, Drivers, Weighbridge & Multi-Dispatch
        $opsRepo = new OperationsRepository($this->connection);
        $opsValidator = new OperationsValidator();
        $wbService = new WeighbridgeService($this->connection, $opsRepo, $auditService);
        $dispatchService = new DispatchService($this->connection, $opsRepo, $masterRepo, $auditService);

        $vehicleController = new VehicleController($this->connection, $opsRepo, $opsValidator, $auditService);
        $driverController = new DriverController($this->connection, $opsRepo, $opsValidator, $auditService);
        $wbController = new WeighbridgeController($opsRepo, $wbService, $opsValidator);
        $dispatchController = new DispatchController($opsRepo, $dispatchService, $opsValidator);

        $this->router->get('/v1/vehicles', [$vehicleController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.view']);
        $this->router->post('/v1/vehicles', [$vehicleController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.operate']);
        $this->router->put('/v1/vehicles/{id}', [$vehicleController, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.operate']);

        $this->router->get('/v1/drivers', [$driverController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.view']);
        $this->router->post('/v1/drivers', [$driverController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.operate']);
        $this->router->put('/v1/drivers/{id}', [$driverController, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.operate']);

        $this->router->get('/v1/weighbridge-entries', [$wbController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.view']);
        $this->router->post('/v1/weighbridge-entries', [$wbController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.operate']);
        $this->router->post('/v1/weighbridge-entries/{id}/complete', [$wbController, 'complete'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.operate']);
        $this->router->post('/v1/weighbridge-entries/{id}/void', [$wbController, 'void'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'weighbridge.void']);

        // Phase 8: Inventory, Stock Ledger, Adjustments & Crusher Production
        $inventoryRepo = new InventoryRepository($this->connection);
        $inventoryLedger = new InventoryLedgerService();
        $productionService = new ProductionService($this->connection, $inventoryLedger, $masterRepo, $auditService);
        $inventoryValidator = new InventoryValidator();

        $dispatchService->setStockDeductionHook(
            static function (\PDO $pdo, \App\Http\RequestContext $ctx, int $productId, string $unitCode, int $dispatchId, string $qty) use ($inventoryLedger): void {
                $inventoryLedger->applyMovement(
                    $pdo,
                    $ctx,
                    $productId,
                    $unitCode,
                    'DISPATCH_OUT',
                    bcmul($qty, '-1', 3),
                    'dispatch',
                    $dispatchId,
                    'Dispatch outward deduction'
                );
            }
        );

        $invController = new InventoryController($inventoryRepo, $productionService, $inventoryValidator);
        $prodController = new ProductionController($inventoryRepo, $productionService, $inventoryValidator);
        $adjController = new StockAdjustmentController($inventoryRepo, $productionService, $inventoryValidator);

        $this->router->get('/v1/inventory', [$invController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'inventory.view']);
        $this->router->get('/v1/inventory/ledger', [$invController, 'ledger'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'inventory.view']);
        $this->router->post('/v1/inventory/inward', [$invController, 'inward'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'production.manage']);

        $this->router->get('/v1/production-records', [$prodController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'inventory.view']);
        $this->router->post('/v1/production-records', [$prodController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'production.manage']);

        $this->router->get('/v1/stock-adjustments', [$adjController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'inventory.view']);
        $this->router->post('/v1/stock-adjustments', [$adjController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'stock.adjust.request']);
        $this->router->post('/v1/stock-adjustments/{id}/approve', [$adjController, 'approve'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'stock.adjust.approve']);
        $this->router->post('/v1/stock-adjustments/{id}/reject', [$adjController, 'reject'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'stock.adjust.approve']);

        $this->router->get('/v1/dispatches', [$dispatchController, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'dispatch.view']);
        $this->router->post('/v1/dispatches', [$dispatchController, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'dispatch.create', 'idempotent' => true]);
        $this->router->post('/v1/dispatches/{id}/deliver', [$dispatchController, 'deliver'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'dispatch.deliver']);

        // Phase 9: Invoices, Credit/Debit Notes, Supplier Bills, Payments & Outstanding
        $acctRepo = new AccountingRepository($this->connection);
        $acctValidator = new AccountingValidator();
        $invoiceService = new InvoiceService($this->connection, $acctRepo, $masterRepo, $auditService);
        $paymentService = new PaymentAllocationService($this->connection, $masterRepo, $auditService);
        $outstandingService = new OutstandingService($this->connection);

        $invCtrl = new InvoiceController($acctRepo, $invoiceService, $acctValidator);
        $cdnCtrl = new CreditDebitNoteController($acctRepo, $invoiceService, $acctValidator);
        $billCtrl = new SupplierBillController($acctRepo, $invoiceService, $acctValidator);
        $payCtrl = new PaymentController($acctRepo, $paymentService, $acctValidator);
        $ledgerCtrl = new LedgerController($outstandingService);

        $this->router->get('/v1/invoices', [$invCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'invoice.view']);
        $this->router->get('/v1/invoices/unbilled-dispatches', [$invCtrl, 'unbilledDispatches'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'invoice.create']);
        $this->router->post('/v1/invoices', [$invCtrl, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'invoice.create']);
        $this->router->put('/v1/invoices/{id}', [$invCtrl, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'invoice.create']);
        $this->router->delete('/v1/invoices/{id}', [$invCtrl, 'destroy'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'invoice.create']);
        $this->router->post('/v1/invoices/{id}/finalize', [$invCtrl, 'finalize'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'invoice.finalize', 'idempotent' => true]);

        $this->router->get('/v1/credit-debit-notes', [$cdnCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'invoice.view']);
        $this->router->post('/v1/credit-debit-notes', [$cdnCtrl, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'invoice.credit_note', 'idempotent' => true]);

        $this->router->get('/v1/supplier-bills', [$billCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'supplier_bill.manage']);
        $this->router->post('/v1/supplier-bills', [$billCtrl, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'supplier_bill.manage']);

        $this->router->get('/v1/payments', [$payCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'payment.view']);
        $this->router->post('/v1/payments', [$payCtrl, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'payment.record', 'idempotent' => true]);
        $this->router->post('/v1/payment-allocations', [$payCtrl, 'allocate'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'payment.allocate', 'idempotent' => true]);

        $this->router->get('/v1/ledger/outstanding', [$ledgerCtrl, 'outstanding'], ['auth' => true, 'require_company' => true, 'permission' => 'payment.view']);

        // Phase 10: Employees, Attendance & Payroll
        $hrRepo = new HrRepository($this->connection);
        $hrValidator = new HrValidator();
        $payrollService = new PayrollService($this->connection, $hrRepo, $auditService);

        $empCtrl = new EmployeeController($hrRepo, $payrollService, $hrValidator);
        $attCtrl = new AttendanceController($hrRepo, $payrollService, $hrValidator);
        $payRunCtrl = new PayrollController($hrRepo, $payrollService, $hrValidator);

        $this->router->get('/v1/employees', [$empCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'hr.view']);
        $this->router->post('/v1/employees', [$empCtrl, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'hr.manage']);
        $this->router->put('/v1/employees/{id}', [$empCtrl, 'update'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'hr.manage']);
        $this->router->post('/v1/employees/{id}/advances', [$empCtrl, 'advance'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'payroll.manage', 'idempotent' => true]);

        $this->router->get('/v1/attendance', [$attCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'hr.view']);
        $this->router->post('/v1/attendance', [$attCtrl, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'attendance.mark']);
        $this->router->post('/v1/attendance/bulk', [$attCtrl, 'bulk'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'attendance.mark']);

        $this->router->get('/v1/payroll', [$payRunCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'payroll.manage']);
        $this->router->post('/v1/payroll/run', [$payRunCtrl, 'run'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'payroll.manage']);
        $this->router->post('/v1/payroll/{id}/approve', [$payRunCtrl, 'approve'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'payroll.manage', 'idempotent' => true]);
        $this->router->post('/v1/payroll/{id}/pay', [$payRunCtrl, 'pay'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'payroll.manage', 'idempotent' => true]);

        // Phase 11: Machinery, Maintenance & Fleet Fuel
        $machRepo = new MachineryRepository($this->connection);
        $machValidator = new MachineryValidator();
        $maintService = new MaintenanceService($this->connection, $machRepo, $auditService);

        $machCtrl = new MachineryController($machRepo, $maintService, $machValidator);
        $maintCtrl = new MaintenanceController($machRepo, $maintService, $machValidator);
        $fuelCtrl = new FleetFuelController($machRepo, $maintService, $machValidator);

        $this->router->get('/v1/machinery', [$machCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'machinery.view']);
        $this->router->post('/v1/machinery', [$machCtrl, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'machinery.manage']);
        $this->router->post('/v1/machinery/{id}/meter', [$machCtrl, 'updateMeter'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'machinery.manage']);

        $this->router->get('/v1/maintenance/schedules', [$maintCtrl, 'schedules'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'machinery.view']);
        $this->router->post('/v1/maintenance/schedules', [$maintCtrl, 'storeSchedule'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'machinery.manage']);
        $this->router->get('/v1/maintenance/records', [$maintCtrl, 'records'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'machinery.view']);
        $this->router->post('/v1/maintenance/records', [$maintCtrl, 'storeRecord'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'machinery.manage']);

        $this->router->get('/v1/fleet/fuel-logs', [$fuelCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'machinery.view']);
        $this->router->post('/v1/fleet/fuel-logs', [$fuelCtrl, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'machinery.manage']);

        // Phase 12: Compliance & Environmental Documents
        $storage = new LocalFilesystemStorage($this->backendRoot . '/storage/uploads');
        $compRepo = new ComplianceRepository($this->connection);
        $compValidator = new ComplianceValidator();
        $compService = new ComplianceService($this->connection, $compRepo, $storage, $auditService);
        $compCtrl = new ComplianceController($compRepo, $compService, $compValidator);

        $this->router->get('/v1/compliance-documents', [$compCtrl, 'index'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'compliance.view']);
        $this->router->post('/v1/compliance-documents', [$compCtrl, 'store'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'compliance.manage']);
        $this->router->patch('/v1/compliance-documents/{id}/renewal-status', [$compCtrl, 'updateRenewalStatus'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'compliance.manage']);
        $this->router->post('/v1/compliance-documents/{id}/file', [$compCtrl, 'uploadFile'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'compliance.manage']);
        $this->router->get('/v1/compliance-documents/{id}/file', [$compCtrl, 'downloadFile'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'compliance.view']);
        $this->router->get('/v1/compliance-documents/rules', [$compCtrl, 'rules'], ['auth' => true, 'require_company' => true, 'permission' => 'compliance.view']);
        $this->router->post('/v1/compliance-documents/rules', [$compCtrl, 'storeRule'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'compliance.manage']);

        // Phase 13: Notifications, Mailer/SMS Drivers & Reminders
        $mailerDriver = strtolower((string) ($_ENV['MAILER_DRIVER'] ?? 'log'));
        $mailer = $mailerDriver === 'smtp'
            ? new SmtpMailer(
                (string) ($_ENV['SMTP_HOST'] ?? ''),
                (int) ($_ENV['SMTP_PORT'] ?? 587),
                (string) ($_ENV['SMTP_USERNAME'] ?? ''),
                (string) ($_ENV['SMTP_PASSWORD'] ?? ''),
                (string) ($_ENV['SMTP_FROM'] ?? ''),
                $this->logger
            )
            : new LocalLogMailer($this->logger);
        $smsProvider = new LocalLogSmsProvider($this->logger);

        $notifRepo = new NotificationRepository($this->connection);
        $pushRepo = new \App\Repositories\PushSubscriptionRepository($this->connection);
        $notifSettingsRepo = new \App\Repositories\NotificationSettingsRepository($this->connection);
        $webPushService = new \App\Services\WebPushService($pushRepo);
        $this->reminderRunner = new ReminderRunnerService($this->connection, $compRepo, $mailer, $smsProvider, $auditService);
        $notifCtrl = new NotificationController($notifRepo, $this->reminderRunner, $pushRepo, $webPushService, $notifSettingsRepo);

        $this->router->get('/v1/notifications', [$notifCtrl, 'index'], ['auth' => true, 'require_company' => true, 'permission' => 'notifications.view']);
        $this->router->post('/v1/notifications/{id}/read', [$notifCtrl, 'markRead'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'notifications.view']);
        $this->router->get('/v1/notifications/logs', [$notifCtrl, 'logs'], ['auth' => true, 'require_company' => true, 'permission' => 'notifications.view']);
        $this->router->get('/v1/notifications/push/config', [$notifCtrl, 'pushConfig'], ['auth' => true, 'require_company' => true, 'permission' => 'notifications.view']);
        $this->router->post('/v1/notifications/push/subscribe', [$notifCtrl, 'pushSubscribe'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'notifications.view']);
        $this->router->post('/v1/notifications/push/unsubscribe', [$notifCtrl, 'pushUnsubscribe'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'notifications.view']);
        $this->router->post('/v1/notifications/push/test', [$notifCtrl, 'pushTest'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'notifications.view']);
        $this->router->get('/v1/notifications/settings', [$notifCtrl, 'getSettings'], ['auth' => true, 'require_company' => true, 'permission' => 'notifications.manage']);
        $this->router->post('/v1/notifications/settings', [$notifCtrl, 'updateSetting'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'notifications.manage']);
        $this->router->post('/v1/reminders/dispatch', [$notifCtrl, 'dispatchReminders'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'permission' => 'notifications.manage']);

        // Phase 14: Dashboards, Financial/Operational Reports & CSV Exports
        $reportRepo = new ReportRepository($this->connection);
        $dashCtrl = new DashboardController($reportRepo);
        $reportCtrl = new ReportController($reportRepo);

        $this->router->get('/v1/dashboards/overview', [$dashCtrl, 'overview'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'reports.operational.view']);
        $this->router->get('/v1/reports/production', [$reportCtrl, 'production'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'reports.operational.view']);
        $this->router->get('/v1/reports/sales', [$reportCtrl, 'sales'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'reports.operational.view']);
        $this->router->get('/v1/reports/inventory', [$reportCtrl, 'inventory'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'reports.operational.view']);
        $this->router->get('/v1/reports/financial/gst', [$reportCtrl, 'gstSales'], ['auth' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'reports.financial.view']);
        $this->router->get('/v1/reports/statements/{partyType}/{id}', [$reportCtrl, 'partyStatement'], ['auth' => true, 'require_company' => true, 'permission' => 'reports.financial.view']);
        $this->router->get('/v1/reports/plant-comparison', [$reportCtrl, 'plantComparison'], ['auth' => true, 'require_company' => true, 'permission' => 'reports.operational.view']);

        // Phase 15: SaaS Readiness, Provisioning, Plan Quotas & Billing Gateway
        $billingGateway = new LocalManualBillingGateway($this->logger);
        $provisioningService = new TenantProvisioningService($this->connection, $billingGateway, $auditService);
        $tenantCtrl = new TenantAdminController($provisioningService, $quotaService);

        $this->router->get('/v1/admin/tenants', [$tenantCtrl, 'tenants'], ['auth' => true, 'super_admin' => true]);
        $this->router->post('/v1/admin/tenants', [$tenantCtrl, 'provision'], ['auth' => true, 'csrf' => true, 'super_admin' => true]);
        $this->router->patch('/v1/admin/tenants/{id}/status', [$tenantCtrl, 'updateStatus'], ['auth' => true, 'csrf' => true, 'super_admin' => true]);
        $this->router->post('/v1/admin/tenants/{id}/subscription', [$tenantCtrl, 'changePlan'], ['auth' => true, 'csrf' => true, 'super_admin' => true]);
        $this->router->get('/v1/admin/plans', [$tenantCtrl, 'plans'], ['auth' => true]);

        // Guided Business Onboarding Wizard
        $onboardingRepo = new \App\Repositories\OnboardingRepository($this->connection->getPdo());
        $onboardingService = new \App\Services\OnboardingService($this->connection, $onboardingRepo, $auditService);
        $onboardingCtrl = new \App\Controllers\OnboardingController($onboardingService, $this->session);

        $this->router->get('/v1/onboarding/status', [$onboardingCtrl, 'status'], ['auth' => true, 'require_company' => true]);
        $this->router->post('/v1/onboarding/step', [$onboardingCtrl, 'saveStep'], ['auth' => true, 'csrf' => true, 'require_company' => true]);
        $this->router->post('/v1/onboarding/complete', [$onboardingCtrl, 'complete'], ['auth' => true, 'csrf' => true, 'require_company' => true]);
        $this->router->get('/v1/onboarding/checklist', [$onboardingCtrl, 'checklist'], ['auth' => true, 'require_company' => true]);
        $this->router->get('/v1/onboarding/dashboard-summary', [$onboardingCtrl, 'dashboardSummary'], ['auth' => true, 'require_company' => true]);
        $this->router->get('/v1/tenant/subscription', [$tenantCtrl, 'currentSubscription'], ['auth' => true, 'require_company' => true]);

        // Phase 16: Optional AI Assistant (Disabled by default; zero raw SQL; strict RBAC per tool)
        $aiEnabled = filter_var($_ENV['AI_ASSISTANT_ENABLED'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
        $aiProvider = $aiEnabled
            ? new HttpAiProvider(
                (string) ($_ENV['AI_ASSISTANT_ENDPOINT'] ?? ''),
                (string) ($_ENV['AI_ASSISTANT_API_KEY'] ?? ''),
                (string) ($_ENV['AI_ASSISTANT_MODEL'] ?? 'gpt-4o-mini'),
                $this->logger
            )
            : new DisabledAiProvider();
        $aiRegistry = new AssistantToolRegistry($this->connection, $reportRepo, $outstandingService, $compRepo, $hrRepo, $auditService);
        $aiCtrl = new AiAssistantController($aiProvider, $aiRegistry);

        $this->router->get('/v1/assistant/status', [$aiCtrl, 'status'], ['auth' => true]);
        $this->router->post('/v1/assistant/query', [$aiCtrl, 'query'], ['auth' => true, 'csrf' => true, 'require_company' => true, 'require_plant' => true, 'permission' => 'assistant.query']);
    }
}
