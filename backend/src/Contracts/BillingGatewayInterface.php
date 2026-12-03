<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Portable SaaS subscription billing gateway abstraction (local manual ledger now, Razorpay/Stripe later).
 */
interface BillingGatewayInterface
{
    /** @return array{gateway: string, status: string, external_ref: string} */
    public function recordSubscriptionCharge(int $companyId, int $amountPaise, string $planCode, ?string $reference = null): array;
}
