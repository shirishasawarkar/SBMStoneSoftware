<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

/**
 * Pure date evaluator keeping document expiry status strictly independent of renewal application status.
 */
final class ComplianceExpiryEvaluator
{
    /**
     * @return array{expiry_status: string, days_remaining: int}
     */
    public static function evaluate(string $expiryDate, int $soonThresholdDays = 30, ?string $today = null): array
    {
        $todayDate = new DateTimeImmutable($today ?? date('Y-m-d'));
        $expDate = new DateTimeImmutable($expiryDate);
        $diff = (int) $todayDate->diff($expDate)->format('%r%a');

        if ($diff < 0) {
            $status = 'EXPIRED';
        } elseif ($diff <= $soonThresholdDays) {
            $status = 'EXPIRING_SOON';
        } else {
            $status = 'VALID';
        }

        return [
            'expiry_status' => $status,
            'days_remaining' => $diff,
        ];
    }
}
