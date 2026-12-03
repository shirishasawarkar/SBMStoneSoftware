<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\MasterRepository;

/**
 * Resolves effective-dated product pricing (customer override > plant standard rate) in integer paise.
 */
final class RateResolutionService
{
    public function __construct(private readonly MasterRepository $masters)
    {
    }

    /** @return array<string, mixed> */
    public function resolve(
        int $companyId,
        int $plantId,
        int $productId,
        ?int $customerId,
        ?string $unitCode,
        string $onDate
    ): array {
        $product = $this->masters->findProduct($productId, $companyId);
        if ($product === null) {
            throw new ApiException('NOT_FOUND', 'Product not found in active company.', 404);
        }

        $resolvedUnit = $unitCode !== null && $unitCode !== '' ? $unitCode : (string) $product['default_unit'];
        $rateRow = $this->masters->findEffectiveRate($companyId, $plantId, $productId, $customerId, $resolvedUnit, $onDate);
        if ($rateRow === null) {
            throw new ApiException('NOT_FOUND', 'No active rate configured for this product/plant/date.', 404);
        }

        return [
            'product_id' => $productId,
            'plant_id' => $plantId,
            'customer_id' => $rateRow['customer_id'] !== null ? (int) $rateRow['customer_id'] : null,
            'scope' => $rateRow['customer_id'] !== null ? 'CUSTOMER_OVERRIDE' : 'PLANT_STANDARD',
            'unit_code' => $resolvedUnit,
            'rate_paise' => (int) $rateRow['rate_paise'],
            'gst_rate_bps' => (int) $product['gst_rate_bps'],
            'effective_from' => $rateRow['effective_from'],
            'effective_to' => $rateRow['effective_to'],
            'rate_id' => (int) $rateRow['id'],
        ];
    }
}
