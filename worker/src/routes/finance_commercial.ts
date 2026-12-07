export async function handleFinanceCommercialRoutes(
  path: string,
  _url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response
): Promise<Response | null> {
  // Payments
  if (path === '/api/finance/payments.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM payments WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO payments (company_id, customer_id, supplier_id, payment_date, amount_paise, mode, reference, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.customer_id ? Number(b.customer_id) : null, b.supplier_id ? Number(b.supplier_id) : null, b.payment_date || new Date().toISOString().slice(0, 10), Number(b.amount_paise || 0), b.mode || 'BANK', b.reference || null, b.remarks || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Supplier Bills
  if (path === '/api/finance/bills.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM supplier_bills WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO supplier_bills (company_id, supplier_id, bill_number, bill_date, amount_paise, status) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, Number(b.supplier_id), String(b.bill_number || `BILL-${Date.now().toString().slice(-6)}`), b.bill_date || new Date().toISOString().slice(0, 10), Number(b.amount_paise || 0), b.status || 'PENDING')
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Outstanding
  if (path === '/api/finance/outstanding.php' && request.method === 'GET') {
    const rows = await db
      .prepare(
        `SELECT c.id AS customer_id, c.name AS customer_name,
                COALESCE(SUM(i.total_paise), 0) AS invoiced_paise
         FROM customers c
         LEFT JOIN invoices i ON i.customer_id = c.id AND i.company_id = c.company_id AND i.status = 'FINALIZED'
         WHERE c.company_id = ? AND c.is_active = 1
         GROUP BY c.id, c.name`
      )
      .bind(companyId)
      .all();
    return json({ success: true, data: rows.results || [] });
  }

  // Cashbook
  if (path === '/api/accounts/cashbook.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM cashbook_entries WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO cashbook_entries (company_id, entry_date, entry_type, amount_paise, description) VALUES (?, ?, ?, ?, ?)')
        .bind(companyId, b.entry_date || new Date().toISOString().slice(0, 10), b.entry_type || 'RECEIPT', Number(b.amount_paise || 0), b.description || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Ledger
  if (path === '/api/accounts/ledger.php' && request.method === 'GET') {
    return json({ success: true, data: [] });
  }

  // Quotations
  if (path === '/api/commercial/quotations.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM quotations WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO quotations (company_id, quote_number, customer_id, quote_date, total_paise, status) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, String(b.quote_number || `QT-${Date.now().toString().slice(-6)}`), Number(b.customer_id), b.quote_date || new Date().toISOString().slice(0, 10), Number(b.total_paise || 0), b.status || 'DRAFT')
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Bookings
  if (path === '/api/commercial/bookings.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM bookings WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO bookings (company_id, booking_number, customer_id, material_id, booked_mt, status) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, String(b.booking_number || `BK-${Date.now().toString().slice(-6)}`), Number(b.customer_id), Number(b.material_id), Number(b.booked_mt || 0), b.status || 'OPEN')
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  return null;
}
