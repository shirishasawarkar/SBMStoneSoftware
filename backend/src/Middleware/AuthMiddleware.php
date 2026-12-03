<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\ApiException;
use App\Repositories\UserRepository;
use App\Security\SessionManager;

/**
 * Verifies an active authenticated session and returns the active user record.
 */
final class AuthMiddleware
{
    public function __construct(
        private readonly SessionManager $session,
        private readonly UserRepository $users
    ) {
    }

    /** @return array<string, mixed> */
    public function authenticate(): array
    {
        $userId = $this->session->getUserId();
        if ($userId === null) {
            throw new ApiException('UNAUTHENTICATED', 'Authentication is required.', 401);
        }

        $user = $this->users->findById($userId);
        if ($user === null || (int) $user['is_active'] !== 1) {
            $this->session->destroy();
            throw new ApiException('UNAUTHENTICATED', 'Session is invalid or account is disabled.', 401);
        }

        return $user;
    }
}
