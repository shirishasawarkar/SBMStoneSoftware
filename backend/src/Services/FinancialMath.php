<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Exact integer-paise financial arithmetic using BCMath (never IEEE 754 float).
 */
final class FinancialMath
{
    /**
     * Computes taxable paise = round(quantity * unitRatePaise) without floating point.
     */
    public static function multiplyQtyRate(string $quantity, int $unitRatePaise): int
    {
        $raw = bcmul($quantity, (string) $unitRatePaise, 4);
        return self::roundBcToInt($raw);
    }

    /**
     * Computes tax paise from taxable_paise and basis points (e.g. 500 = 5.00%).
     */
    public static function computeTaxPaise(int $taxablePaise, int $gstBps): int
    {
        $num = bcmul((string) $taxablePaise, (string) $gstBps, 4);
        $divided = bcdiv($num, '10000', 4);
        return self::roundBcToInt($divided);
    }

    /**
     * Splits GST into CGST + SGST (intra-state) or IGST (inter-state) summing cleanly to total tax.
     *
     * @return array{taxable_paise: int, cgst_paise: int, sgst_paise: int, igst_paise: int, total_tax_paise: int, line_total_paise: int}
     */
    public static function calculateLineTotals(
        string $quantity,
        int $unitRatePaise,
        int $gstBps,
        bool $isInterState = false
    ): array {
        $taxable = self::multiplyQtyRate($quantity, $unitRatePaise);
        $tax = self::computeTaxPaise($taxable, $gstBps);

        if ($isInterState) {
            $cgst = 0;
            $sgst = 0;
            $igst = $tax;
        } else {
            $cgst = intdiv($tax, 2);
            $sgst = $tax - $cgst;
            $igst = 0;
        }

        return [
            'taxable_paise' => $taxable,
            'cgst_paise' => $cgst,
            'sgst_paise' => $sgst,
            'igst_paise' => $igst,
            'total_tax_paise' => $tax,
            'line_total_paise' => $taxable + $tax,
        ];
    }

    /**
     * Prorates a monthly integer-paise amount across worked units / total days in month.
     */
    public static function prorateMonthly(int $monthlyPaise, string $workedUnits, int $daysInMonth): int
    {
        if ($daysInMonth <= 0) {
            return 0;
        }
        $num = bcmul((string) $monthlyPaise, $workedUnits, 4);
        $div = bcdiv($num, (string) $daysInMonth, 4);
        return self::roundBcToInt($div);
    }

    private static function roundBcToInt(string $decimal): int
    {
        $isNeg = str_starts_with($decimal, '-');
        $abs = $isNeg ? substr($decimal, 1) : $decimal;
        $rounded = bcadd($abs, '0.5000', 0);
        $intVal = (int) $rounded;
        return $isNeg ? -$intVal : $intVal;
    }
}
