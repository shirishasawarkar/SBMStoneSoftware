<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\ReportRepository;
use App\Services\CsvExporter;

final class ReportController
{
    public function __construct(private readonly ReportRepository $repo)
    {
    }

    public function production(Request $request): void
    {
        $ctx = $request->context;
        [$from, $to] = $this->dateRange($request);
        $rows = $this->repo->productionReport((int) $ctx->companyId, (int) $ctx->plantId, $from, $to);
        if ($this->wantsCsv($request)) {
            $this->emitCsv(
                'production_report.csv',
                ['Batch #', 'Shift Date', 'Shift', 'Input Product', 'Consumed Qty', 'Output Qty', 'Yield %'],
                array_map(fn ($r) => [$r['batch_number'], $r['shift_date'], $r['shift_code'], $r['input_product'], $r['input_consumed_qty'], $r['total_output_qty'], $r['yield_percent']], $rows)
            );
            return;
        }
        Response::json($rows, 200, $request->requestId);
    }

    public function sales(Request $request): void
    {
        $ctx = $request->context;
        [$from, $to] = $this->dateRange($request);
        $rows = $this->repo->salesReport((int) $ctx->companyId, (int) $ctx->plantId, $from, $to);
        if ($this->wantsCsv($request)) {
            $this->emitCsv(
                'sales_report.csv',
                ['Date', 'Product Code', 'Product Name', 'Unit', 'Dispatch Count', 'Total Qty', 'Est Value Paise'],
                array_map(fn ($r) => [$r['dispatch_date'], $r['product_code'], $r['product_name'], $r['unit_code'], $r['dispatch_count'], $r['total_qty'], $r['estimated_value_paise']], $rows)
            );
            return;
        }
        Response::json($rows, 200, $request->requestId);
    }

    public function inventory(Request $request): void
    {
        $ctx = $request->context;
        $rows = $this->repo->inventoryReport((int) $ctx->companyId, (int) $ctx->plantId);
        if ($this->wantsCsv($request)) {
            $this->emitCsv(
                'inventory_valuation.csv',
                ['Code', 'Product', 'Category', 'Unit', 'Current Qty', 'Default Rate Paise', 'Estimated Value Paise'],
                array_map(fn ($r) => [$r['product_code'], $r['product_name'], $r['category'], $r['unit_code'], $r['current_qty'], $r['default_rate_paise'], $r['estimated_value_paise']], $rows)
            );
            return;
        }
        Response::json($rows, 200, $request->requestId);
    }

    public function gstSales(Request $request): void
    {
        $ctx = $request->context;
        [$from, $to] = $this->dateRange($request);
        $rows = $this->repo->gstSalesRegister((int) $ctx->companyId, (int) $ctx->plantId, $from, $to);
        if ($this->wantsCsv($request)) {
            $this->emitCsv(
                'gst_sales_register.csv',
                ['Invoice #', 'Date', 'Customer', 'GSTIN', 'Inter-State', 'Taxable Paise', 'CGST Paise', 'SGST Paise', 'IGST Paise', 'Total Paise'],
                array_map(fn ($r) => [$r['invoice_number'], $r['invoice_date'], $r['customer_name'], $r['customer_gstin'], $r['is_inter_state'], $r['subtotal_paise'], $r['cgst_paise'], $r['sgst_paise'], $r['igst_paise'], $r['total_paise']], $rows)
            );
            return;
        }
        Response::json($rows, 200, $request->requestId);
    }

    public function partyStatement(Request $request): void
    {
        $ctx = $request->context;
        $partyType = strtoupper((string) $request->param('partyType', ''));
        if (!in_array($partyType, ['CUSTOMER', 'SUPPLIER'], true)) {
            throw new ApiException('INVALID_PARTY_TYPE', 'partyType must be CUSTOMER or SUPPLIER.', 422);
        }
        $partyId = (int) $request->param('id', '0');
        [$from, $to] = $this->dateRange($request);
        $stmt = $this->repo->partyStatement((int) $ctx->companyId, $partyType, $partyId, $from, $to);
        if (!$stmt) {
            throw new ApiException('PARTY_NOT_FOUND', 'Party not found in company.', 404);
        }

        if ($this->wantsCsv($request)) {
            $this->emitCsv(
                strtolower($partyType) . "_statement_{$partyId}.csv",
                ['Date', 'Ref #', 'Doc Type', 'Debit Paise', 'Credit Paise', 'Running Balance Paise'],
                array_map(fn ($r) => [$r['txn_date'], $r['ref_no'], $r['doc_type'], $r['debit_paise'], $r['credit_paise'], $r['running_balance_paise']], $stmt['entries'])
            );
            return;
        }
        Response::json($stmt, 200, $request->requestId);
    }

    public function plantComparison(Request $request): void
    {
        $ctx = $request->context;
        [$from, $to] = $this->dateRange($request);
        $rows = $this->repo->plantComparison((int) $ctx->companyId, $ctx, $from, $to);
        if ($this->wantsCsv($request)) {
            $this->emitCsv(
                'plant_comparison.csv',
                ['Plant Code', 'Plant Name', 'Output Qty', 'Finalized Sales Paise', 'Maintenance Cost Paise', 'Fuel Cost Paise'],
                array_map(fn ($r) => [$r['plant_code'], $r['plant_name'], $r['production_output_qty'], $r['finalized_sales_paise'], $r['maintenance_cost_paise'], $r['fuel_cost_paise']], $rows)
            );
            return;
        }
        Response::json($rows, 200, $request->requestId);
    }

    /** @return array{0: ?string, 1: ?string} */
    private function dateRange(Request $request): array
    {
        $from = $request->queryParam('from');
        $to = $request->queryParam('to');
        return [is_string($from) && $from !== '' ? $from : null, is_string($to) && $to !== '' ? $to : null];
    }

    private function wantsCsv(Request $request): bool
    {
        return strtolower((string) ($request->queryParam('format') ?? '')) === 'csv';
    }

    /**
     * @param list<string> $headers
     * @param list<list<mixed>> $rows
     */
    private function emitCsv(string $filename, array $headers, array $rows): void
    {
        $csv = CsvExporter::toCsv($headers, $rows);
        Response::$lastStatusCode = 200;
        if (!headers_sent()) {
            http_response_code(200);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('X-Content-Type-Options: nosniff');
        }
        echo $csv;
    }
}
