<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Validates Invoices, Credit/Debit Notes, Supplier Bills, Payments & Allocations.
 */
final class AccountingValidator extends BaseValidator
{
    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateInvoiceDraft(array $input): array
    {
        $this->resetErrors();
        $customerId = $this->intVal($input, 'customer_id', true, 1);
        $invoiceDate = $this->dateStr($input, 'invoice_date', true);
        $dueDate = $this->dateStr($input, 'due_date', true);
        $isInterState = $this->boolFlag($input, 'is_inter_state', false);
        $dispatchIdsRaw = $input['dispatch_ids'] ?? null;

        if ($invoiceDate !== null && $dueDate !== null && $dueDate < $invoiceDate) {
            $this->addError('due_date', 'due_date must be >= invoice_date.');
        }

        $dispatchIds = [];
        if (!is_array($dispatchIdsRaw) || $dispatchIdsRaw === []) {
            $this->addError('dispatch_ids', 'Select at least one dispatch to invoice.');
        } else {
            foreach ($dispatchIdsRaw as $d) {
                if (filter_var($d, FILTER_VALIDATE_INT) === false || (int) $d <= 0) {
                    $this->addError('dispatch_ids', 'Dispatch IDs must be positive integers.');
                    break;
                }
                $dispatchIds[] = (int) $d;
            }
        }
        $this->throwIfInvalid();

        return [
            'customer_id' => (int) $customerId,
            'invoice_date' => (string) $invoiceDate,
            'due_date' => (string) $dueDate,
            'is_inter_state' => $isInterState ? 1 : 0,
            'dispatch_ids' => array_values(array_unique($dispatchIds)),
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateCreditDebitNote(array $input): array
    {
        $this->resetErrors();
        $invoiceId = $this->intVal($input, 'invoice_id', true, 1);
        $type = $this->enumVal($input, 'note_type', ['CREDIT_NOTE', 'DEBIT_NOTE'], true);
        $date = $this->dateStr($input, 'note_date', true);
        $reason = $this->str($input, 'reason', true, 255, 5);
        $totalPaise = $this->intVal($input, 'total_paise', true, 1);
        $this->throwIfInvalid();

        return [
            'invoice_id' => (int) $invoiceId,
            'note_type' => (string) $type,
            'note_date' => (string) $date,
            'reason' => (string) $reason,
            'total_paise' => (int) $totalPaise,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateSupplierBill(array $input): array
    {
        $this->resetErrors();
        $supplierId = $this->intVal($input, 'supplier_id', true, 1);
        $billNo = $this->str($input, 'bill_number', true, 64, 2);
        $billDate = $this->dateStr($input, 'bill_date', true);
        $dueDate = $this->dateStr($input, 'due_date', true);
        $totalPaise = $this->intVal($input, 'total_paise', true, 1);
        $notes = $this->str($input, 'notes', false, 255);

        if ($billDate !== null && $dueDate !== null && $dueDate < $billDate) {
            $this->addError('due_date', 'due_date must be >= bill_date.');
        }
        $this->throwIfInvalid();

        return [
            'supplier_id' => (int) $supplierId,
            'bill_number' => strtoupper((string) $billNo),
            'bill_date' => (string) $billDate,
            'due_date' => (string) $dueDate,
            'total_paise' => (int) $totalPaise,
            'notes' => $notes,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validatePayment(array $input): array
    {
        $this->resetErrors();
        $direction = $this->enumVal($input, 'direction', ['RECEIPT_FROM_CUSTOMER', 'PAYMENT_TO_SUPPLIER'], true);
        $partyId = $this->intVal($input, 'party_id', true, 1);
        $date = $this->dateStr($input, 'payment_date', true);
        $amountPaise = $this->intVal($input, 'amount_paise', true, 1);
        $mode = $this->enumVal($input, 'payment_mode', ['CASH', 'UPI', 'NEFT_RTGS', 'CHEQUE', 'CARD'], false) ?? 'NEFT_RTGS';
        $ref = $this->str($input, 'reference_no', false, 96);
        $this->throwIfInvalid();

        return [
            'direction' => (string) $direction,
            'party_type' => $direction === 'RECEIPT_FROM_CUSTOMER' ? 'CUSTOMER' : 'SUPPLIER',
            'party_id' => (int) $partyId,
            'payment_date' => (string) $date,
            'amount_paise' => (int) $amountPaise,
            'payment_mode' => $mode,
            'reference_no' => $ref,
        ];
    }

    /** @param array<string, mixed> $input @return array<string, mixed> */
    public function validateAllocation(array $input): array
    {
        $this->resetErrors();
        $paymentId = $this->intVal($input, 'payment_id', false, 1);
        $advanceId = $this->intVal($input, 'advance_id', false, 1);
        $targetType = $this->enumVal($input, 'target_type', ['INVOICE', 'SUPPLIER_BILL'], true);
        $targetId = $this->intVal($input, 'target_id', true, 1);
        $amountPaise = $this->intVal($input, 'allocated_paise', true, 1);

        if (($paymentId === null && $advanceId === null) || ($paymentId !== null && $advanceId !== null)) {
            $this->addError('payment_id', 'Provide exactly one of payment_id or advance_id.');
        }
        if ($advanceId !== null && $targetType !== 'INVOICE') {
            $this->addError('target_type', 'Customer advances can only be allocated to INVOICE.');
        }
        $this->throwIfInvalid();

        return [
            'payment_id' => $paymentId,
            'advance_id' => $advanceId,
            'target_type' => (string) $targetType,
            'target_id' => (int) $targetId,
            'allocated_paise' => (int) $amountPaise,
        ];
    }
}
