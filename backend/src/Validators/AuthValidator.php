<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validates authentication and context-switch payloads.
 */
final class AuthValidator extends BaseValidator
{
    /**
     * @param array<string, mixed> $input
     * @return array{email: string, password: string}
     */
    public function validateLogin(array $input): array
    {
        $this->resetErrors();
        $email = $this->email($input, 'email', true);
        $password = $this->str($input, 'password', true, 128, 1);
        $this->throwIfInvalid();

        return [
            'email' => (string) $email,
            'password' => (string) $password,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{company_id: int, plant_id: ?int}
     */
    public function validateSwitchContext(array $input): array
    {
        $this->resetErrors();
        $companyId = $this->intVal($input, 'company_id', true, 1);
        $plantId = $this->intVal($input, 'plant_id', false, 1);
        $this->throwIfInvalid();

        return [
            'company_id' => (int) $companyId,
            'plant_id' => $plantId,
        ];
    }
}
