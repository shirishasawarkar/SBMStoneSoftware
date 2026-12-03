<?php

declare(strict_types=1);

/**
 * Scheduled CLI job for daily compliance expiry & overdue payment reminders.
 * Usage (Windows Task Scheduler / Linux cron): C:\xampp\php\php.exe database\jobs\run_reminders.php
 */

use App\Bootstrap\AppKernel;
use App\Bootstrap\Autoloader;

$root = dirname(__DIR__, 2);
$backendRoot = $root . '/backend';
require_once $backendRoot . '/src/Bootstrap/Autoloader.php';
Autoloader::register('App\\', $backendRoot . '/src');

$kernel = new AppKernel($backendRoot);
$result = $kernel->reminderRunner->runDailyReminders();

echo json_encode(['success' => true, 'data' => $result], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
