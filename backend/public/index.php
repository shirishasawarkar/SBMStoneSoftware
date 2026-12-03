<?php

declare(strict_types=1);

use App\Bootstrap\AppKernel;
use App\Bootstrap\Autoloader;
use App\Http\Request;

$backendRoot = dirname(__DIR__);
require_once $backendRoot . '/src/Bootstrap/Autoloader.php';

Autoloader::register('App\\', $backendRoot . '/src');

$requestId = 'req_' . bin2hex(random_bytes(8));
$kernel = new AppKernel($backendRoot);

set_exception_handler(static function (Throwable $e) use ($kernel, $requestId): void {
    $kernel->handleException($e, $requestId);
});

$request = Request::fromGlobals($requestId);
$kernel->handle($request);
