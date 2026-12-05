<?php

declare(strict_types=1);

require __DIR__ . '/../src/Bootstrap/Autoloader.php';
App\Bootstrap\Autoloader::register('App\\', __DIR__ . '/../src');

$config = new App\Config\Config(__DIR__ . '/../config');
$conn = new App\Database\Connection($config->get('database'));
$pdo = $conn->getPdo();

$repo = new App\Repositories\OnboardingRepository($pdo);
$audit = new App\Services\AuditService();
$svc = new App\Services\OnboardingService($conn, $repo, $audit);

// 1. Business Super Admin context (company 1, user 2)
$ctx = new App\Http\RequestContext(2, 'owner@sbmstone.local', 'Company Owner', false, 1, 1, 'COMPANY_OWNER', true, [1], ['*']);
$status = $svc->getStatus($ctx);
if (!isset($status['progress']['company_id']) || (int) $status['progress']['company_id'] !== 1) {
    fwrite(STDERR, "Failed: company_id mismatch\n");
    exit(1);
}

// 2. Save business_type & company_details
$svc->saveStep($ctx, 'business_type', ['business_type' => 'STONE_CRUSHER']);
$svc->saveStep($ctx, 'company_details', ['name' => 'SBM Stone Crusher Pvt Ltd', 'city' => 'Pune', 'state' => 'Maharashtra']);

// 3. Skip optional step
$svc->saveStep($ctx, 'customers', [], true);

// 4. Complete onboarding
$done = $svc->completeOnboarding($ctx);
if (($done['progress']['status'] ?? '') !== 'COMPLETED') {
    fwrite(STDERR, "Failed: onboarding not marked COMPLETED\n");
    exit(1);
}

// 5. Checklist
$checklist = $svc->getChecklist($ctx);
if (count($checklist) !== 7) {
    fwrite(STDERR, "Failed: checklist count\n");
    exit(1);
}

echo "ALL_ONBOARDING_SERVICE_TESTS_PASSED\n";
