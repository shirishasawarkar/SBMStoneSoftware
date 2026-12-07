export async function handleInvoicingRoutes(
  path: string,
  url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response
): Promise<Response | null> {
  if (path === '/api/invoicing/invoices.php') {
    if (request.method === 'GET') {
      const rows = await db
        .prepare(
          `SELECT inv.*, c.name AS customer_name
           FROM invoices inv
           LEFT JOIN customers c ON c.id = inv.customer_id
           WHERE inv.company_id = ?
           ORDER BY inv.id DESC LIMIT 100`
        )
        .bind(companyId)
        .all();
      return json({ success: true, data: rows.results || [] });
    }

    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const customerId = Number(b.customer_id || 0);
      if (!customerId) return json({ success: false, error: 'customer_id is required.' }, 422);

      const invoiceNumber = String(b.invoice_number || `INV-${Date.now().toString().slice(-6)}`);
      const invoiceDate = String(b.invoice_date || new Date().toISOString().slice(0, 10));
      const subtotalPaise = Number(b.subtotal_paise || 0);
      const cgstPaise = Number(b.cgst_paise || 0);
      const sgstPaise = Number(b.sgst_paise || 0);
      const igstPaise = Number(b.igst_paise || 0);
      const totalPaise = Number(b.total_paise || subtotalPaise + cgstPaise + sgstPaise + igstPaise);

      const res = await db
        .prepare(
          `INSERT INTO invoices
           (company_id, invoice_number, customer_id, invoice_date, subtotal_paise, cgst_paise, sgst_paise, igst_paise, total_paise, status, remarks)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`
        )
        .bind(
          companyId,
          invoiceNumber,
          customerId,
          invoiceDate,
          subtotalPaise,
          cgstPaise,
          sgstPaise,
          igstPaise,
          totalPaise,
          b.status || 'DRAFT',
          b.remarks || null
        )
        .run();

      return json({ success: true, data: { id: res.meta.last_row_id, invoice_number: invoiceNumber } }, 201);
    }

    if (request.method === 'PUT') {
      const b = (await request.json()) as Record<string, unknown>;
      const id = Number(b.id || 0);
      if (!id) return json({ success: false, error: 'Invoice id is required.' }, 422);

      const existing = await db
        .prepare('SELECT status FROM invoices WHERE id = ? AND company_id = ? LIMIT 1')
        .bind(id, companyId)
        .first<{ status: string }>();

      if (!existing) return json({ success: false, error: 'Invoice not found.' }, 404);
      if (existing.status === 'FINALIZED') {
        return json({ success: false, error: 'Finalized invoices are immutable and cannot be edited.' }, 409);
      }

      await db
        .prepare('UPDATE invoices SET status = ? WHERE id = ? AND company_id = ?')
        .bind(b.status || 'FINALIZED', id, companyId)
        .run();
      return json({ success: true });
    }
  }

  if (path === '/api/invoicing/gst-summary.php' && request.method === 'GET') {
    const month = (url.searchParams.get('month') || new Date().toISOString().slice(0, 7)).trim();
    const summary = await db
      .prepare(
        `SELECT COUNT(*) AS invoice_count,
                COALESCE(SUM(subtotal_paise), 0) AS taxable_paise,
                COALESCE(SUM(cgst_paise), 0) AS cgst_paise,
                COALESCE(SUM(sgst_paise), 0) AS sgst_paise,
                COALESCE(SUM(igst_paise), 0) AS igst_paise,
                COALESCE(SUM(total_paise), 0) AS total_paise
         FROM invoices
         WHERE company_id = ? AND invoice_date LIKE ? AND status = 'FINALIZED'`
      )
      .bind(companyId, `${month}%`)
      .first();

    return json({ success: true, data: summary || {} });
  }

  if (path === '/api/invoicing/unbilled-challans.php' && request.method === 'GET') {
    const customerId = Number(url.searchParams.get('customer_id') || 0);
    const rows = await db
      .prepare(
        `SELECT d.id, d.slip_number AS dc_no, d.created_at AS dispatch_time, d.vehicle_number,
                m.name AS material_name, ROUND(d.net_weight_kg / 1000.0, 3) AS net_weight_mt,
                ROUND(d.net_weight_kg / 1000.0, 3) AS billed_qty, COALESCE(m.unit, 'MT') AS billing_unit,
                ROUND(d.total_amount_paise / 100.0, 2) AS total_amount
         FROM weighbridge_dispatches d
         LEFT JOIN materials m ON m.id = d.material_id
         WHERE d.company_id = ? AND (? = 0 OR d.customer_id = ?) AND d.status = 'COMPLETED'
         ORDER BY d.id DESC LIMIT 50`
      )
      .bind(companyId, customerId, customerId)
      .all();
    return json({ success: true, supply_type: 'INTRA_STATE', challans: rows.results || [] });
  }

  return null;
}
