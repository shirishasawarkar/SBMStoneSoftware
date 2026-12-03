<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\LoggerInterface;
use App\Contracts\MailerInterface;

/**
 * Local development mailer that logs emails instead of requiring an external mail server.
 */
final class LocalLogMailer implements MailerInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function send(string $toEmail, string $subject, string $bodyText): bool
    {
        $this->logger->info('LocalLogMailer dispatch', [
            'to' => $toEmail,
            'subject' => $subject,
            'body_length' => strlen($bodyText),
        ]);

        return true;
    }
}
