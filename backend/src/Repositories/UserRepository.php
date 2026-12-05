<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Data access for user authentication and brute-force rate limiting.
 */
final class UserRepository extends BaseRepository
{
    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id, email, phone, full_name, password_hash, is_super_admin, is_active, last_login_at
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => strtolower(trim($email))]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findByIdentifier(string $identifier): ?array
    {
        $trimmed = trim($identifier);
        if (str_contains($trimmed, '@')) {
            return $this->findByEmail($trimmed);
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        $stmt = $this->pdo()->prepare(
            'SELECT id, email, phone, full_name, password_hash, is_super_admin, is_active, last_login_at
             FROM users
             WHERE phone = :digits OR phone = :raw OR email = :email
             ORDER BY id ASC
             LIMIT 1'
        );
        $stmt->execute([
            ':digits' => $digits !== '' ? $digits : $trimmed,
            ':raw' => $trimmed,
            ':email' => strtolower($trimmed),
        ]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $userId): ?array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT id, email, phone, full_name, is_super_admin, is_active, last_login_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function updateLastLogin(int $userId): void
    {
        $stmt = $this->pdo()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $stmt->execute([':id' => $userId]);
    }

    public function countRecentFailedAttempts(string $email, string $ipAddress, int $windowMinutes = 15): int
    {
        $stmt = $this->pdo()->prepare(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE email = :email
               AND ip_address = :ip
               AND succeeded = 0
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)'
        );
        $stmt->bindValue(':email', strtolower(trim($email)));
        $stmt->bindValue(':ip', $ipAddress);
        $stmt->bindValue(':minutes', $windowMinutes, \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function recordLoginAttempt(string $email, string $ipAddress, bool $succeeded): void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO login_attempts (email, ip_address, succeeded, attempted_at)
             VALUES (:email, :ip, :succeeded, NOW())'
        );
        $stmt->execute([
            ':email' => strtolower(trim($email)),
            ':ip' => $ipAddress,
            ':succeeded' => $succeeded ? 1 : 0,
        ]);
    }
}
