<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\LoggerInterface;
use App\Contracts\MailerInterface;

/**
 * Portable SMTP socket mailer configured strictly from backend/.env (zero external deps).
 */
final class SmtpMailer implements MailerInterface
{
    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $username,
        private readonly string $password,
        private readonly string $fromEmail,
        private readonly LoggerInterface $logger
    ) {
    }

    public function send(string $toEmail, string $subject, string $bodyText): bool
    {
        if ($this->host === '' || $this->fromEmail === '') {
            $this->logger->error('SmtpMailer misconfigured: SMTP_HOST or SMTP_FROM missing');
            return false;
        }

        $fp = @fsockopen($this->host, $this->port, $errno, $errstr, 5.0);
        if (!$fp) {
            $this->logger->error('SmtpMailer connection failed', ['host' => $this->host, 'port' => $this->port, 'errno' => $errno]);
            return false;
        }

        try {
            $expect = static function ($stream, string $prefix): bool {
                $line = '';
                while (($chunk = fgets($stream, 512)) !== false) {
                    $line = $chunk;
                    if (strlen($chunk) < 4 || $chunk[3] !== '-') {
                        break;
                    }
                }
                return str_starts_with($line, $prefix);
            };
            $cmd = static function ($stream, string $line): void {
                fwrite($stream, $line . "\r\n");
            };

            if (!$expect($fp, '220')) {
                return false;
            }
            $cmd($fp, 'EHLO sbmstone.local');
            if (!$expect($fp, '250')) {
                return false;
            }

            if ($this->username !== '') {
                $cmd($fp, 'AUTH LOGIN');
                if (!$expect($fp, '334')) {
                    return false;
                }
                $cmd($fp, base64_encode($this->username));
                if (!$expect($fp, '334')) {
                    return false;
                }
                $cmd($fp, base64_encode($this->password));
                if (!$expect($fp, '235')) {
                    return false;
                }
            }

            $cmd($fp, "MAIL FROM:<{$this->fromEmail}>");
            if (!$expect($fp, '250')) {
                return false;
            }
            $cmd($fp, "RCPT TO:<{$toEmail}>");
            if (!$expect($fp, '250') && !$expect($fp, '251')) {
                return false;
            }
            $cmd($fp, 'DATA');
            if (!$expect($fp, '354')) {
                return false;
            }

            $payload = "From: <{$this->fromEmail}>\r\n"
                . "To: <{$toEmail}>\r\n"
                . "Subject: {$subject}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
                . str_replace("\n.", "\n..", $bodyText) . "\r\n.";
            $cmd($fp, $payload);
            $ok = $expect($fp, '250');
            $cmd($fp, 'QUIT');
            return $ok;
        } finally {
            fclose($fp);
        }
    }
}
