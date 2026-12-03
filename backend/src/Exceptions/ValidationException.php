<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Exception thrown when server-side request validation fails (HTTP 422).
 */
final class ValidationException extends ApiException
{
    /** @param array<string, list<string>> $fieldErrors */
    public function __construct(array $fieldErrors, string $message = 'Validation failed.')
    {
        parent::__construct('VALIDATION_ERROR', $message, 422, $fieldErrors);
    }
}
