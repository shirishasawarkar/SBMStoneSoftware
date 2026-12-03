<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Contracts\BillingGatewayInterface;
use App\Contracts\LoggerInterface;

/**
 * Local offline billing driver recording manual/invoice subscription charges without external cloud calls.
 */
final class LocalManualBillingGateway implements BillingGatewayInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function recordSubscriptionCharge(int $companyId, int $amountPaise, string $planCode, ?string $reference = null): array
    {
        $extRef = $reference && $reference !== '' ? $reference : 'MAN_' . date('YmdHis') . '_' . $companyId;
        $this->logger->info('LocalManualBillingGateway charge recorded', [
            'company_id' => $companyId,
            'plan_code' => $planCode,
            'amount_paise' => $amountPaise,
            'external_ref' => $extRef,
        ]);

        return [
            'gateway' => 'LOCAL_MANUAL',
            'status' => 'SUCCEEDED',
            'external_ref' => $extRef,
        ];
    }
}
