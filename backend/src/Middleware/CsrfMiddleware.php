<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\ApiException;
use App\Http\Request;
use App\Security\SessionManager;

/**
 * Enforces constant-time X-CSRF-Token verification on mutating requests.
 */
final class CsrfMiddleware
{
    public function __construct(private readonly SessionManager $session)
    {
    }

    public function verify(Request $request): void
    {
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $token = $request->header('x-csrf-token');
        if (!$this->session->verifyCsrfToken($token)) {
            throw new ApiException('CSRF_INVALID', 'Missing or invalid CSRF token.', 403);
        }
    }
}
