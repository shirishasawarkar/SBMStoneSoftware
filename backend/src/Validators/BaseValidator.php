<?php

declare(strict_types=1);

namespace App\Validators;

use App\Exceptions\ValidationException;

/**
 * Shared server-side input validator helpers.
 */
abstract class BaseValidator
{
    /** @var array<string, list<string>> */
    protected array $errors = [];

    protected function resetErrors(): void
    {
        $this->errors = [];
    }

    protected function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    protected function throwIfInvalid(string $message = 'Validation failed.'): void
    {
        if ($this->errors !== []) {
            throw new ValidationException($this->errors, $message);
        }
    }

    /** @param array<string, mixed> $input */
    protected function str(array $input, string $field, bool $required = true, int $maxLen = 255, int $minLen = 0): ?string
    {
        $raw = $input[$field] ?? null;
        if ($raw === null || trim((string) $raw) === '') {
            if ($required) {
                $this->addError($field, 'This field is required.');
            }
            return null;
        }

        $val = trim((string) $raw);
        $len = mb_strlen($val);
        if ($len < $minLen) {
            $this->addError($field, "Must be at least {$minLen} characters.");
        }
        if ($len > $maxLen) {
            $this->addError($field, "Must not exceed {$maxLen} characters.");
        }

        return $val;
    }

    /** @param array<string, mixed> $input */
    protected function email(array $input, string $field, bool $required = true): ?string
    {
        $val = $this->str($input, $field, $required, 191);
        if ($val !== null && filter_var($val, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, 'Must be a valid email address.');
        }

        return $val !== null ? strtolower($val) : null;
    }

    /** @param array<string, mixed> $input */
    protected function intVal(array $input, string $field, bool $required = true, ?int $min = null, ?int $max = null): ?int
    {
        $raw = $input[$field] ?? null;
        if ($raw === null || $raw === '') {
            if ($required) {
                $this->addError($field, 'This field is required.');
            }
            return null;
        }

        if (filter_var($raw, FILTER_VALIDATE_INT) === false) {
            $this->addError($field, 'Must be an integer.');
            return null;
        }

        $intVal = (int) $raw;
        if ($min !== null && $intVal < $min) {
            $this->addError($field, "Must be >= {$min}.");
        }
        if ($max !== null && $intVal > $max) {
            $this->addError($field, "Must be <= {$max}.");
        }

        return $intVal;
    }

    /** @param array<string, mixed> $input */
    protected function decimalStr(array $input, string $field, bool $required = true, bool $positive = false): ?string
    {
        $raw = $input[$field] ?? null;
        if ($raw === null || trim((string) $raw) === '') {
            if ($required) {
                $this->addError($field, 'This field is required.');
            }
            return null;
        }

        $val = trim((string) $raw);
        if (preg_match('/^-?\d+(?:\.\d{1,3})?$/', $val) !== 1) {
            $this->addError($field, 'Must be a valid decimal number (up to 3 decimal places).');
            return null;
        }

        if ($positive && bccomp($val, '0', 3) <= 0) {
            $this->addError($field, 'Must be greater than zero.');
        }

        return $val;
    }

    /** @param array<string, mixed> $input */
    protected function dateStr(array $input, string $field, bool $required = true): ?string
    {
        $val = $this->str($input, $field, $required, 10);
        if ($val === null) {
            return null;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $val);
        if ($dt === false || $dt->format('Y-m-d') !== $val) {
            $this->addError($field, 'Must be a valid date in YYYY-MM-DD format.');
        }

        return $val;
    }

    /**
     * @param array<string, mixed> $input
     * @param list<string> $allowed
     */
    protected function enumVal(array $input, string $field, array $allowed, bool $required = true): ?string
    {
        $val = $this->str($input, $field, $required, 64);
        if ($val !== null && !in_array($val, $allowed, true)) {
            $this->addError($field, 'Must be one of: ' . implode(', ', $allowed) . '.');
        }

        return $val;
    }

    /** @param array<string, mixed> $input */
    protected function boolFlag(array $input, string $field, bool $default = false): bool
    {
        if (!array_key_exists($field, $input) || $input[$field] === null) {
            return $default;
        }

        return filter_var($input[$field], FILTER_VALIDATE_BOOLEAN);
    }
}
