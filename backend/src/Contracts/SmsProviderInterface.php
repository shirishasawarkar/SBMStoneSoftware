<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Portable SMS / messaging delivery abstraction.
 */
interface SmsProviderInterface
{
    public function send(string $phoneNumber, string $message): bool;
}
