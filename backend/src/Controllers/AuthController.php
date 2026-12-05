<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Security\SessionManager;
use App\Services\AuthService;
use App\Validators\AuthValidator;

/**
 * HTTP transport endpoints for session authentication, CSRF, and tenant context.
 */
final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly AuthValidator $validator,
        private readonly SessionManager $session
    ) {
    }

    public function login(Request $request): void
    {
        $data = $this->validator->validateLogin($request->body);
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $payload = $this->auth->login($data['identifier'], $data['password'], $ip);

        Response::json($payload, 200, $request->requestId);
    }

    public function register(Request $request): void
    {
        $data = $this->validator->validateRegister($request->body);
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $payload = $this->auth->register($data, $ip);

        Response::json($payload, 201, $request->requestId);
    }

    public function logout(Request $request): void
    {
        $this->auth->logout($request->context);
        Response::json(['logged_out' => true], 200, $request->requestId);
    }

    public function me(Request $request): void
    {
        $userId = $request->context?->userId ?? 0;
        $payload = $this->auth->buildSessionPayload($userId);

        Response::json($payload, 200, $request->requestId);
    }

    public function csrf(Request $request): void
    {
        Response::json([
            'csrf_token' => $this->session->getCsrfToken(),
        ], 200, $request->requestId);
    }

    public function switchContext(Request $request): void
    {
        $data = $this->validator->validateSwitchContext($request->body);
        $payload = $this->auth->switchContext(
            $request->context,
            $data['company_id'],
            $data['plant_id']
        );

        Response::json($payload, 200, $request->requestId);
    }
}
