CREATE INDEX IF NOT EXISTS idx_rpt_disp_prod ON dispatches (company_id, plant_id, product_id, dispatch_date);
CREATE INDEX IF NOT EXISTS idx_rpt_prod_date ON production_records (company_id, shift_date, plant_id);
CREATE INDEX IF NOT EXISTS idx_rpt_inv_date ON invoices (company_id, status, invoice_date, plant_id);
CREATE INDEX IF NOT EXISTS idx_rpt_pay_date ON payments (company_id, direction, payment_date, party_id);
CREATE INDEX IF NOT EXISTS idx_rpt_stxn_type ON stock_transactions (company_id, plant_id, txn_type, created_at);
