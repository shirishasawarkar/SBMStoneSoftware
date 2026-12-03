<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Portable email delivery abstraction.
 */
interface MailerInterface
{
    public function send(string $toEmail, string $subject, string $bodyText): bool;
}
