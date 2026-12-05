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
     * @return array{identifier: string, password: string}
     */
    public function validateLogin(array $input): array
    {
        $this->resetErrors();
        $rawIdentifier = trim((string) ($input['identifier'] ?? $input['email'] ?? $input['mobile'] ?? ''));
        if ($rawIdentifier === '') {
            $this->addError('email', 'Email or mobile number is required.');
        } elseif (str_contains($rawIdentifier, '@')) {
            if (filter_var($rawIdentifier, FILTER_VALIDATE_EMAIL) === false) {
                $this->addError('email', 'Must be a valid email address.');
            } else {
                $rawIdentifier = strtolower($rawIdentifier);
            }
        } else {
            $digits = preg_replace('/\D+/', '', $rawIdentifier) ?? '';
            if (strlen($digits) < 10 || strlen($digits) > 15) {
                $this->addError('email', 'Enter a valid email address or 10-digit mobile number.');
            } else {
                $rawIdentifier = $digits;
            }
        }

        $password = $this->str($input, 'password', true, 128, 1);
        $this->throwIfInvalid();

        return [
            'identifier' => $rawIdentifier,
            'password' => (string) $password,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{business_name: string, full_name: string, mobile: string, email: ?string, password: string}
     */
    public function validateRegister(array $input): array
    {
        $this->resetErrors();
        $businessName = $this->str($input, 'business_name', true, 191, 2);
        $fullName = $this->str($input, 'full_name', true, 191, 2);
        $rawMobile = preg_replace('/\D+/', '', (string) ($input['mobile'] ?? '')) ?? '';
        if (strlen($rawMobile) < 10 || strlen($rawMobile) > 15) {
            $this->addError('mobile', 'A valid 10-digit mobile number is required.');
        }
        $email = $this->email($input, 'email', false);
        $password = $this->str($input, 'password', true, 128, 6);
        $this->throwIfInvalid();

        return [
            'business_name' => (string) $businessName,
            'full_name' => (string) $fullName,
            'mobile' => $rawMobile,
            'email' => $email,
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
