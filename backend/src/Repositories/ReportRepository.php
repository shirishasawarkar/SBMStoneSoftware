<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Http\RequestContext;
use PDO;

/**
 * Read-only indexed reporting and reconciliation queries (all financial values in integer paise).
 */
final class ReportRepository extends BaseRepository
{
    public function getOverview(int $companyId, int $plantId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $pdo = $this->pdo();
        $dateClauseProd = '';
        $dateClauseDisp = '';
        $dateClauseInv = '';
        $paramsProd = [':cid' => $companyId, ':pid' => $plantId];
        $paramsDisp = [':cid' => $companyId, ':pid' => $plantId];
        $paramsInv = [':cid' => $companyId, ':pid' => $plantId];

        if ($fromDate !== null && $toDate !== null) {
            $dateClauseProd = ' AND shift_date BETWEEN :f AND :t';
            $dateClauseDisp = ' AND dispatch_date BETWEEN :f AND :t';
            $dateClauseInv = ' AND invoice_date BETWEEN :f AND :t';
            $paramsProd[':f'] = $fromDate;
            $paramsProd[':t'] = $toDate;
            $paramsDisp[':f'] = $fromDate;
            $paramsDisp[':t'] = $toDate;
            $paramsInv[':f'] = $fromDate;
            $paramsInv[':t'] = $toDate;
        }

        $pStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(pr.input_consumed_qty), 0) AS input_qty,
                    COALESCE((SELECT SUM(po.output_qty) FROM production_outputs po JOIN production_records pr2 ON pr2.id = po.production_record_id WHERE pr2.company_id = :cid2 AND pr2.plant_id = :pid2 AND pr2.status = 'POSTED'" . str_replace('shift_date', 'pr2.shift_date', $dateClauseProd) . "), 0) AS output_qty
             FROM production_records pr
             WHERE pr.company_id = :cid AND pr.plant_id = :pid AND pr.status = 'POSTED' {$dateClauseProd}"
        );
        $pStmt->execute(array_merge($paramsProd, [':cid2' => $companyId, ':pid2' => $plantId]));
        $prod = $pStmt->fetch(PDO::FETCH_ASSOC) ?: ['input_qty' => '0.000', 'output_qty' => '0.000'];

        $dStmt = $pdo->prepare(
            "SELECT COUNT(*) AS dispatch_count, COALESCE(SUM(quantity), 0) AS dispatch_qty
             FROM dispatches WHERE company_id = :cid AND plant_id = :pid AND delivery_status <> 'CANCELLED' {$dateClauseDisp}"
        );
        $dStmt->execute($paramsDisp);
        $disp = $dStmt->fetch(PDO::FETCH_ASSOC) ?: ['dispatch_count' => 0, 'dispatch_qty' => '0.000'];

        $iStmt = $pdo->prepare(
            "SELECT COUNT(*) AS invoice_count, COALESCE(SUM(total_paise), 0) AS billed_paise, COALESCE(SUM(allocated_paise), 0) AS collected_paise
             FROM invoices WHERE company_id = :cid AND plant_id = :pid AND status = 'FINALIZED' {$dateClauseInv}"
        );
        $iStmt->execute($paramsInv);
        $inv = $iStmt->fetch(PDO::FETCH_ASSOC) ?: ['invoice_count' => 0, 'billed_paise' => 0, 'collected_paise' => 0];

        $sStmt = $pdo->prepare(
            'SELECT COUNT(*) AS sku_count, COALESCE(SUM(current_qty), 0) AS total_stock_qty FROM inventory_items WHERE company_id = :cid AND plant_id = :pid'
        );
        $sStmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        $stock = $sStmt->fetch(PDO::FETCH_ASSOC) ?: ['sku_count' => 0, 'total_stock_qty' => '0.000'];

        $bStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(booked_qty - cancelled_qty - dispatched_qty), 0) AS pending_booking_qty
             FROM bookings WHERE company_id = :cid AND plant_id = :pid AND status IN ('OPEN', 'PARTIAL')"
        );
        $bStmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        $pendingBookingQty = (string) ($bStmt->fetchColumn() ?: '0.000');

        $yieldPct = bccomp((string) $prod['input_qty'], '0', 3) > 0
            ? bcmul(bcdiv((string) $prod['output_qty'], (string) $prod['input_qty'], 4), '100', 2)
            : '0.00';

        return [
            'production_input_qty' => (string) $prod['input_qty'],
            'production_output_qty' => (string) $prod['output_qty'],
            'yield_percent' => $yieldPct,
            'dispatch_count' => (int) $disp['dispatch_count'],
            'dispatch_qty' => (string) $disp['dispatch_qty'],
            'pending_booking_qty' => $pendingBookingQty,
            'finalized_invoice_count' => (int) $inv['invoice_count'],
            'billed_revenue_paise' => (int) $inv['billed_paise'],
            'collected_paise' => (int) $inv['collected_paise'],
            'stock_sku_count' => (int) $stock['sku_count'],
            'total_stock_qty' => (string) $stock['total_stock_qty'],
        ];
    }

    /** @return list<array<string, mixed>> */
    public function productionReport(int $companyId, int $plantId, ?string $fromDate, ?string $toDate): array
    {
        $sql = "SELECT pr.batch_number, pr.shift_date, pr.shift_code, ip.name AS input_product, pr.input_consumed_qty,
                       COALESCE(SUM(po.output_qty), 0) AS total_output_qty,
                       CASE WHEN pr.input_consumed_qty > 0 THEN ROUND((COALESCE(SUM(po.output_qty), 0) / pr.input_consumed_qty) * 100, 2) ELSE 0 END AS yield_percent
                FROM production_records pr
                JOIN products ip ON ip.id = pr.input_product_id
                LEFT JOIN production_outputs po ON po.production_record_id = pr.id
                WHERE pr.company_id = :cid AND pr.plant_id = :pid AND pr.status = 'POSTED'";
        $params = [':cid' => $companyId, ':pid' => $plantId];
        if ($fromDate && $toDate) {
            $sql .= ' AND pr.shift_date BETWEEN :f AND :t';
            $params[':f'] = $fromDate;
            $params[':t'] = $toDate;
        }
        $sql .= ' GROUP BY pr.id ORDER BY pr.shift_date DESC, pr.id DESC';
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function salesReport(int $companyId, int $plantId, ?string $fromDate, ?string $toDate): array
    {
        $sql = "SELECT d.dispatch_date, p.sku AS product_code, p.name AS product_name, d.unit_code,
                       COUNT(*) AS dispatch_count, SUM(d.quantity) AS total_qty, SUM(ROUND(d.quantity * d.rate_paise)) AS estimated_value_paise
                FROM dispatches d
                JOIN products p ON p.id = d.product_id
                WHERE d.company_id = :cid AND d.plant_id = :pid AND d.delivery_status <> 'CANCELLED'";
        $params = [':cid' => $companyId, ':pid' => $plantId];
        if ($fromDate && $toDate) {
            $sql .= ' AND d.dispatch_date BETWEEN :f AND :t';
            $params[':f'] = $fromDate;
            $params[':t'] = $toDate;
        }
        $sql .= ' GROUP BY d.dispatch_date, p.id, p.sku, p.name, d.unit_code ORDER BY d.dispatch_date DESC, p.name ASC';
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function inventoryReport(int $companyId, int $plantId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT i.product_id, p.sku AS product_code, p.name AS product_name, p.category, i.unit_code, i.current_qty,
                    COALESCE((
                        SELECT pr.rate_paise
                        FROM product_rates pr
                        WHERE pr.company_id = i.company_id AND pr.plant_id = i.plant_id
                          AND pr.product_id = i.product_id AND pr.customer_id IS NULL AND pr.is_active = 1
                        ORDER BY pr.effective_from DESC LIMIT 1
                    ), 0) AS default_rate_paise,
                    ROUND(i.current_qty * COALESCE((
                        SELECT pr.rate_paise
                        FROM product_rates pr
                        WHERE pr.company_id = i.company_id AND pr.plant_id = i.plant_id
                          AND pr.product_id = i.product_id AND pr.customer_id IS NULL AND pr.is_active = 1
                        ORDER BY pr.effective_from DESC LIMIT 1
                    ), 0)) AS estimated_value_paise
             FROM inventory_items i
             JOIN products p ON p.id = i.product_id
             WHERE i.company_id = :cid AND i.plant_id = :pid
             ORDER BY p.name ASC'
        );
        $stmt->execute([':cid' => $companyId, ':pid' => $plantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function gstSalesRegister(int $companyId, int $plantId, ?string $fromDate, ?string $toDate): array
    {
        $sql = "SELECT i.invoice_number, i.invoice_date, c.name AS customer_name, c.gstin AS customer_gstin,
                       i.is_inter_state, i.subtotal_paise,
                       COALESCE(SUM(ii.cgst_paise), 0) AS cgst_paise,
                       COALESCE(SUM(ii.sgst_paise), 0) AS sgst_paise,
                       COALESCE(SUM(ii.igst_paise), 0) AS igst_paise,
                       i.tax_paise, i.total_paise
                FROM invoices i
                JOIN customers c ON c.id = i.customer_id
                LEFT JOIN invoice_items ii ON ii.invoice_id = i.id
                WHERE i.company_id = :cid AND i.plant_id = :pid AND i.status = 'FINALIZED'";
        $params = [':cid' => $companyId, ':pid' => $plantId];
        if ($fromDate && $toDate) {
            $sql .= ' AND i.invoice_date BETWEEN :f AND :t';
            $params[':f'] = $fromDate;
            $params[':t'] = $toDate;
        }
        $sql .= ' GROUP BY i.id ORDER BY i.invoice_date DESC, i.id DESC';
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function partyStatement(int $companyId, string $partyType, int $partyId, ?string $fromDate, ?string $toDate): ?array
    {
        $pdo = $this->pdo();
        $partyType = strtoupper($partyType);
        if ($partyType === 'CUSTOMER') {
            $cStmt = $pdo->prepare('SELECT id, code, name, gstin FROM customers WHERE id = :id AND company_id = :cid LIMIT 1');
            $cStmt->execute([':id' => $partyId, ':cid' => $companyId]);
            $party = $cStmt->fetch(PDO::FETCH_ASSOC);
            if (!$party) {
                return null;
            }

            $entries = [];
            $invStmt = $pdo->prepare(
                "SELECT invoice_date AS txn_date, invoice_number AS ref_no, 'INVOICE' AS doc_type, total_paise AS debit_paise, 0 AS credit_paise
                 FROM invoices WHERE company_id = :cid AND customer_id = :pid AND status = 'FINALIZED'"
            );
            $invStmt->execute([':cid' => $companyId, ':pid' => $partyId]);
            foreach ($invStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $entries[] = $r;
            }

            $cdnStmt = $pdo->prepare(
                "SELECT note_date AS txn_date, note_number AS ref_no, note_type AS doc_type,
                        CASE WHEN note_type = 'DEBIT_NOTE' THEN total_paise ELSE 0 END AS debit_paise,
                        CASE WHEN note_type = 'CREDIT_NOTE' THEN total_paise ELSE 0 END AS credit_paise
                 FROM credit_debit_notes WHERE company_id = :cid AND customer_id = :pid"
            );
            $cdnStmt->execute([':cid' => $companyId, ':pid' => $partyId]);
            foreach ($cdnStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $entries[] = $r;
            }

            $payStmt = $pdo->prepare(
                "SELECT payment_date AS txn_date, payment_number AS ref_no, 'RECEIPT' AS doc_type, 0 AS debit_paise, amount_paise AS credit_paise
                 FROM payments WHERE company_id = :cid AND direction = 'RECEIPT_FROM_CUSTOMER' AND party_type = 'CUSTOMER' AND party_id = :pid"
            );
            $payStmt->execute([':cid' => $companyId, ':pid' => $partyId]);
            foreach ($payStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $entries[] = $r;
            }

            $advStmt = $pdo->prepare(
                "SELECT received_date AS txn_date, receipt_number AS ref_no, 'ADVANCE' AS doc_type, 0 AS debit_paise, amount_paise AS credit_paise
                 FROM advances WHERE company_id = :cid AND customer_id = :pid"
            );
            $advStmt->execute([':cid' => $companyId, ':pid' => $partyId]);
            foreach ($advStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $entries[] = $r;
            }
        } else {
            $sStmt = $pdo->prepare('SELECT id, code, name, gstin FROM suppliers WHERE id = :id AND company_id = :cid LIMIT 1');
            $sStmt->execute([':id' => $partyId, ':cid' => $companyId]);
            $party = $sStmt->fetch(PDO::FETCH_ASSOC);
            if (!$party) {
                return null;
            }

            $entries = [];
            $bStmt = $pdo->prepare(
                "SELECT bill_date AS txn_date, bill_number AS ref_no, 'SUPPLIER_BILL' AS doc_type, 0 AS debit_paise, total_paise AS credit_paise
                 FROM supplier_bills WHERE company_id = :cid AND supplier_id = :pid"
            );
            $bStmt->execute([':cid' => $companyId, ':pid' => $partyId]);
            foreach ($bStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $entries[] = $r;
            }

            $pStmt = $pdo->prepare(
                "SELECT payment_date AS txn_date, payment_number AS ref_no, 'SUPPLIER_PAYMENT' AS doc_type, amount_paise AS debit_paise, 0 AS credit_paise
                 FROM payments WHERE company_id = :cid AND direction = 'PAYMENT_TO_SUPPLIER' AND party_type = 'SUPPLIER' AND party_id = :pid"
            );
            $pStmt->execute([':cid' => $companyId, ':pid' => $partyId]);
            foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $entries[] = $r;
            }
        }

        usort($entries, static fn (array $a, array $b): int => strcmp((string) $a['txn_date'], (string) $b['txn_date']));

        if ($fromDate && $toDate) {
            $entries = array_values(array_filter(
                $entries,
                static fn (array $r): bool => $r['txn_date'] >= $fromDate && $r['txn_date'] <= $toDate
            ));
        }

        $running = 0;
        $totalDebit = 0;
        $totalCredit = 0;
        foreach ($entries as &$e) {
            $d = (int) $e['debit_paise'];
            $c = (int) $e['credit_paise'];
            $totalDebit += $d;
            $totalCredit += $c;
            $running += ($partyType === 'CUSTOMER') ? ($d - $c) : ($c - $d);
            $e['debit_paise'] = $d;
            $e['credit_paise'] = $c;
            $e['running_balance_paise'] = $running;
        }
        unset($e);

        return [
            'party_type' => $partyType,
            'party' => $party,
            'total_debit_paise' => $totalDebit,
            'total_credit_paise' => $totalCredit,
            'closing_balance_paise' => $running,
            'entries' => $entries,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function plantComparison(int $companyId, RequestContext $ctx, ?string $fromDate, ?string $toDate): array
    {
        $pdo = $this->pdo();
        $plantWhere = 'p.company_id = :cid';
        $params = [':cid' => $companyId];

        if (!$ctx->isSuperAdmin && !$ctx->allPlants) {
            if ($ctx->allowedPlantIds === []) {
                return [];
            }
            $placeholders = [];
            foreach ($ctx->allowedPlantIds as $idx => $pid) {
                $key = ':ap_' . $idx;
                $placeholders[] = $key;
                $params[$key] = (int) $pid;
            }
            $plantWhere .= ' AND p.id IN (' . implode(',', $placeholders) . ')';
        }

        $pStmt = $pdo->prepare("SELECT id, code, name FROM plants p WHERE {$plantWhere} ORDER BY p.code ASC");
        $pStmt->execute($params);
        $plants = $pStmt->fetchAll(PDO::FETCH_ASSOC);

        $dateInv = ($fromDate && $toDate) ? ' AND invoice_date BETWEEN :f AND :t' : '';
        $dateProd = ($fromDate && $toDate) ? ' AND pr.shift_date BETWEEN :f AND :t' : '';
        $dateMaint = ($fromDate && $toDate) ? ' AND service_date BETWEEN :f AND :t' : '';
        $dateFuel = ($fromDate && $toDate) ? ' AND log_date BETWEEN :f AND :t' : '';

        $out = [];
        foreach ($plants as $pl) {
            $pid = (int) $pl['id'];
            $pBase = [':cid' => $companyId, ':pid' => $pid];
            if ($fromDate && $toDate) {
                $pBase[':f'] = $fromDate;
                $pBase[':t'] = $toDate;
            }

            $qProd = $pdo->prepare("SELECT COALESCE(SUM(po.output_qty), 0) FROM production_outputs po JOIN production_records pr ON pr.id = po.production_record_id WHERE pr.company_id = :cid AND pr.plant_id = :pid AND pr.status = 'POSTED' {$dateProd}");
            $qProd->execute($pBase);

            $qInv = $pdo->prepare("SELECT COALESCE(SUM(total_paise), 0) FROM invoices WHERE company_id = :cid AND plant_id = :pid AND status = 'FINALIZED' {$dateInv}");
            $qInv->execute($pBase);

            $qMaint = $pdo->prepare("SELECT COALESCE(SUM(total_cost_paise), 0) FROM maintenance_records WHERE company_id = :cid AND plant_id = :pid {$dateMaint}");
            $qMaint->execute($pBase);

            $qFuel = $pdo->prepare("SELECT COALESCE(SUM(total_cost_paise), 0) FROM fleet_fuel_logs WHERE company_id = :cid AND plant_id = :pid {$dateFuel}");
            $qFuel->execute($pBase);

            $out[] = [
                'plant_id' => $pid,
                'plant_code' => (string) $pl['code'],
                'plant_name' => (string) $pl['name'],
                'production_output_qty' => (string) ($qProd->fetchColumn() ?: '0.000'),
                'finalized_sales_paise' => (int) ($qInv->fetchColumn() ?: 0),
                'maintenance_cost_paise' => (int) ($qMaint->fetchColumn() ?: 0),
                'fuel_cost_paise' => (int) ($qFuel->fetchColumn() ?: 0),
            ];
        }
        return $out;
    }
}
