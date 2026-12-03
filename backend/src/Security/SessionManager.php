<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Manages secure PHP session lifecycle and constant-time CSRF tokens.
 */
final class SessionManager
{
    /** @param array<string, mixed> $sessionConfig */
    public function __construct(private readonly array $sessionConfig)
    {
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (PHP_SAPI === 'cli' && headers_sent()) {
            if (!isset($_SESSION) || !is_array($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }

        $name = (string) ($this->sessionConfig['name'] ?? 'sbm_stone_session');
        $lifetime = (int) ($this->sessionConfig['lifetime'] ?? 28800);
        $secure = (bool) ($this->sessionConfig['secure'] ?? false);
        $samesite = (string) ($this->sessionConfig['samesite'] ?? 'Lax');

        if (!headers_sent()) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.gc_maxlifetime', (string) $lifetime);

            session_name($name);
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => $samesite,
            ]);
        }

        session_start();
    }

    public function regenerate(): void
    {
        $this->start();
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
    }

    public function getUserId(): ?int
    {
        $this->start();
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public function getCompanyId(): ?int
    {
        $this->start();
        return isset($_SESSION['company_id']) ? (int) $_SESSION['company_id'] : null;
    }

    public function getPlantId(): ?int
    {
        $this->start();
        return isset($_SESSION['plant_id']) ? (int) $_SESSION['plant_id'] : null;
    }

    public function setAuthenticatedUser(int $userId, ?int $companyId, ?int $plantId): void
    {
        $this->regenerate();
        $_SESSION['user_id'] = $userId;
        $_SESSION['company_id'] = $companyId;
        $_SESSION['plant_id'] = $plantId;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public function setContext(?int $companyId, ?int $plantId): void
    {
        $this->start();
        $_SESSION['company_id'] = $companyId;
        $_SESSION['plant_id'] = $plantId;
    }

    public function getCsrfToken(): string
    {
        $this->start();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public function verifyCsrfToken(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        $expected = $this->getCsrfToken();
        return hash_equals($expected, $token);
    }

    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];

        if (!headers_sent() && ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false),
                (bool) ($params['httponly'] ?? true)
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
