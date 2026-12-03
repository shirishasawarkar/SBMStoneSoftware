<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\LoggerInterface;
use App\Contracts\SmsProviderInterface;

/**
 * Local development SMS provider that records outgoing message attempts to logs.
 */
final class LocalLogSmsProvider implements SmsProviderInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function send(string $phoneNumber, string $message): bool
    {
        $this->logger->info('LocalLogSmsProvider dispatch', [
            'to' => $phoneNumber,
            'message_length' => strlen($message),
        ]);

        return true;
    }
}
