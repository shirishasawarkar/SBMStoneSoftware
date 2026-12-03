<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validates Quotations, Bookings, Sales Orders, and Advance Receipts.
 */
final class CommercialValidator extends BaseValidator
{
    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateQuotation(array $input): array
    {
        $this->resetErrors();
        $customerId = $this->intVal($input, 'customer_id', true, 1);
        $quoteDate = $this->dateStr($input, 'quote_date', true);
        $validUntil = $this->dateStr($input, 'valid_until', true);
        $notes = $this->str($input, 'notes', false, 255);
        $itemsRaw = $input['items'] ?? null;

        if ($quoteDate !== null && $validUntil !== null && $validUntil < $quoteDate) {
            $this->addError('valid_until', 'valid_until must be >= quote_date.');
        }

        $items = [];
        if (!is_array($itemsRaw) || $itemsRaw === []) {
            $this->addError('items', 'At least one quotation line item is required.');
        } else {
            foreach ($itemsRaw as $idx => $item) {
                if (!is_array($item)) {
                    $this->addError("items.{$idx}", 'Invalid line item.');
                    continue;
                }
                $pid = $this->intVal($item, 'product_id', true, 1);
                $qty = $this->decimalStr($item, 'quantity', true, true);
                $unit = $this->enumVal($item, 'unit_code', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
                $rate = $this->intVal($item, 'unit_rate_paise', true, 1);
                $gst = $this->intVal($item, 'gst_rate_bps', false, 0, 2800) ?? 500;
                $items[] = [
                    'product_id' => (int) $pid,
                    'quantity' => (string) $qty,
                    'unit_code' => $unit,
                    'unit_rate_paise' => (int) $rate,
                    'gst_rate_bps' => $gst,
                ];
            }
        }
        $this->throwIfInvalid();

        return [
            'customer_id' => (int) $customerId,
            'quote_date' => (string) $quoteDate,
            'valid_until' => (string) $validUntil,
            'notes' => $notes,
            'items' => $items,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateBooking(array $input): array
    {
        $this->resetErrors();
        $customerId = $this->intVal($input, 'customer_id', true, 1);
        $productId = $this->intVal($input, 'product_id', true, 1);
        $bookingDate = $this->dateStr($input, 'booking_date', true);
        $bookedQty = $this->decimalStr($input, 'booked_qty', true, true);
        $unitCode = $this->enumVal($input, 'unit_code', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
        $ratePaise = $this->intVal($input, 'agreed_rate_paise', true, 1);
        $quotationId = $this->intVal($input, 'quotation_id', false, 1);
        $notes = $this->str($input, 'notes', false, 255);
        $this->throwIfInvalid();

        return [
            'customer_id' => (int) $customerId,
            'product_id' => (int) $productId,
            'booking_date' => (string) $bookingDate,
            'booked_qty' => (string) $bookedQty,
            'unit_code' => $unitCode,
            'agreed_rate_paise' => (int) $ratePaise,
            'quotation_id' => $quotationId,
            'notes' => $notes,
        ];
    }

    /** @param array<string, mixed> $input */
    public function validateBookingCancel(array $input): string
    {
        $this->resetErrors();
        $qty = $this->decimalStr($input, 'cancel_qty', true, true);
        $this->throwIfInvalid();
        return (string) $qty;
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateSalesOrder(array $input): array
    {
        $this->resetErrors();
        $customerId = $this->intVal($input, 'customer_id', true, 1);
        $productId = $this->intVal($input, 'product_id', true, 1);
        $bookingId = $this->intVal($input, 'booking_id', false, 1);
        $orderDate = $this->dateStr($input, 'order_date', true);
        $qty = $this->decimalStr($input, 'ordered_qty', true, true);
        $unitCode = $this->enumVal($input, 'unit_code', ['MT', 'CUM', 'CFT', 'KG', 'TRIP'], false) ?? 'MT';
        $site = $this->str($input, 'delivery_site', false, 255);
        $this->throwIfInvalid();

        return [
            'customer_id' => (int) $customerId,
            'product_id' => (int) $productId,
            'booking_id' => $bookingId,
            'order_date' => (string) $orderDate,
            'ordered_qty' => (string) $qty,
            'unit_code' => $unitCode,
            'delivery_site' => $site,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateAdvance(array $input): array
    {
        $this->resetErrors();
        $customerId = $this->intVal($input, 'customer_id', true, 1);
        $bookingId = $this->intVal($input, 'booking_id', false, 1);
        $receivedDate = $this->dateStr($input, 'received_date', true);
        $amountPaise = $this->intVal($input, 'amount_paise', true, 1);
        $mode = $this->enumVal($input, 'payment_mode', ['CASH', 'UPI', 'NEFT_RTGS', 'CHEQUE', 'CARD'], false) ?? 'NEFT_RTGS';
        $ref = $this->str($input, 'reference_no', false, 96);
        $this->throwIfInvalid();

        return [
            'customer_id' => (int) $customerId,
            'booking_id' => $bookingId,
            'received_date' => (string) $receivedDate,
            'amount_paise' => (int) $amountPaise,
            'payment_mode' => $mode,
            'reference_no' => $ref,
        ];
    }
}
