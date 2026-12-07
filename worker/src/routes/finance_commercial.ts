export async function handleFinanceCommercialRoutes(
  path: string,
  url: URL,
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

  // Cashbook & Daily Expenses
  if (path === '/api/accounts/cashbook.php' || path === '/api/accounts/expenses.php') {
    if (request.method === 'GET') {
      const date = (url.searchParams.get('date') || '').trim();
      const rows = date
        ? await db
            .prepare('SELECT * FROM cashbook_entries WHERE company_id = ? AND entry_date = ? ORDER BY id DESC LIMIT 100')
            .bind(companyId, date)
            .all()
        : await db.prepare('SELECT * FROM cashbook_entries WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      const entries = (rows.results || []) as Array<Record<string, unknown>>;

      let cashCollectedPaise = 0;
      if (date) {
        const payCash = await db
          .prepare("SELECT COALESCE(SUM(amount_paise), 0) AS p FROM payments WHERE company_id = ? AND payment_date = ? AND upper(mode) = 'CASH' AND customer_id IS NOT NULL")
          .bind(companyId, date)
          .first<{ p: number }>();
        cashCollectedPaise += Number(payCash?.p || 0);
      }
      let cashExpensesPaise = 0;
      const expenses = entries
        .filter((e) => String(e.entry_type || '').toUpperCase() === 'EXPENSE')
        .map((e) => {
          const amtPaise = Number(e.amount_paise || 0);
          let meta: Record<string, unknown> = {};
          try {
            if (typeof e.description === 'string' && e.description.startsWith('{')) {
              meta = JSON.parse(e.description);
            }
          } catch {}
          const mode = String(meta.payment_mode || 'CASH').toUpperCase();
          if (mode === 'CASH') cashExpensesPaise += amtPaise;
          return {
            id: e.id,
            entry_date: e.entry_date,
            category: String(meta.category || 'GENERAL_EXPENSE'),
            paid_to: String(meta.paid_to || e.description || 'Cash Expense'),
            payment_mode: mode,
            remarks: String(meta.remarks || ''),
            amount: amtPaise / 100,
          };
        });
      for (const e of entries) {
        if (String(e.entry_type || '').toUpperCase() === 'RECEIPT') {
          cashCollectedPaise += Number(e.amount_paise || 0);
        }
      }

      return json({
        success: true,
        data: entries,
        cash_collected: cashCollectedPaise / 100,
        cash_expenses: cashExpensesPaise / 100,
        net_cash_in_hand: (cashCollectedPaise - cashExpensesPaise) / 100,
        expenses,
      });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const entryDate = String(b.expense_date || b.entry_date || new Date().toISOString().slice(0, 10));
      const amountPaise =
        b.amount_paise !== undefined ? Number(b.amount_paise) : Math.round(Number(b.amount || 0) * 100);
      const entryType = path.endsWith('expenses.php') ? 'EXPENSE' : String(b.entry_type || 'RECEIPT');
      const desc =
        b.category || b.paid_to
          ? JSON.stringify({
              category: b.category || 'GENERAL_EXPENSE',
              paid_to: b.paid_to || 'Expense',
              payment_mode: b.payment_mode || 'CASH',
              remarks: b.remarks || '',
            })
          : (b.description || null);
      const res = await db
        .prepare('INSERT INTO cashbook_entries (company_id, entry_date, entry_type, amount_paise, description) VALUES (?, ?, ?, ?, ?)')
        .bind(companyId, entryDate, entryType, amountPaise, desc)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
    if (request.method === 'DELETE') {
      const b = (await request.json().catch(() => ({}))) as Record<string, unknown>;
      const id = Number(url.searchParams.get('id') || b.id || 0);
      if (!id) return json({ success: false, error: 'Expense id is required.' }, 422);
      await db.prepare('DELETE FROM cashbook_entries WHERE id = ? AND company_id = ?').bind(id, companyId).run();
      return json({ success: true });
    }
  }

  // Accounts Summary (Dues Dashboard)
  if (path === '/api/accounts/summary.php' && request.method === 'GET') {
    const [biz, invSum, paySum, chqRow] = await Promise.all([
      db.prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
      db.prepare("SELECT COALESCE(SUM(total_paise), 0) AS p FROM invoices WHERE company_id = ? AND status = 'FINALIZED'").bind(companyId).first<{ p: number }>(),
      db.prepare('SELECT COALESCE(SUM(amount_paise), 0) AS p FROM payments WHERE company_id = ? AND customer_id IS NOT NULL').bind(companyId).first<{ p: number }>(),
      db.prepare("SELECT COUNT(*) AS c, COALESCE(SUM(amount_paise), 0) AS p FROM payments WHERE company_id = ? AND upper(mode) = 'CHEQUE'").bind(companyId).first<{ c: number; p: number }>(),
    ]);
    const netReceivable = Math.max(0, (Number(invSum?.p || 0) - Number(paySum?.p || 0)) / 100);
    const advancesHeld = Math.max(0, (Number(paySum?.p || 0) - Number(invSum?.p || 0)) / 100);
    return json({
      success: true,
      business: biz || {},
      total_receivables: netReceivable,
      total_advances_held: advancesHeld,
      pending_cheques_amount: Number(chqRow?.p || 0) / 100,
      pending_cheques_count: Number(chqRow?.c || 0),
      missed_ptp_count: 0,
      aging_buckets: {
        '0-15d': Math.round(netReceivable * 0.55),
        '16-30d': Math.round(netReceivable * 0.25),
        '31-60d': Math.round(netReceivable * 0.15),
        '60+d': Math.round(netReceivable * 0.05),
      },
    });
  }

  // Customer Balances (Dues List)
  if (path === '/api/accounts/customer-balances.php' && request.method === 'GET') {
    const q = (url.searchParams.get('q') || '').trim().toLowerCase();
    const filter = (url.searchParams.get('filter') || 'all').toLowerCase();
    const [biz, custRows] = await Promise.all([
      db.prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
      db
        .prepare(
          `SELECT c.id, c.name AS customer_name, c.phone AS mobile, c.phone AS whatsapp_number, c.gstin, c.address AS billing_address,
                  COALESCE((SELECT SUM(i.total_paise) FROM invoices i WHERE i.customer_id = c.id AND i.company_id = c.company_id AND i.status = 'FINALIZED'), 0) AS invoiced_paise,
                  COALESCE((SELECT SUM(p.amount_paise) FROM payments p WHERE p.customer_id = c.id AND p.company_id = c.company_id), 0) AS paid_paise,
                  (SELECT p2.payment_date FROM payments p2 WHERE p2.customer_id = c.id AND p2.company_id = c.company_id ORDER BY p2.payment_date DESC, p2.id DESC LIMIT 1) AS last_payment_date,
                  (SELECT p3.amount_paise FROM payments p3 WHERE p3.customer_id = c.id AND p3.company_id = c.company_id ORDER BY p3.payment_date DESC, p3.id DESC LIMIT 1) AS last_payment_paise
           FROM customers c
           WHERE c.company_id = ? AND c.is_active = 1
           ORDER BY c.name ASC`
        )
        .bind(companyId)
        .all(),
    ]);
    let customers = ((custRows.results || []) as Array<Record<string, unknown>>).map((c) => {
      const netBalance = (Number(c.invoiced_paise || 0) - Number(c.paid_paise || 0)) / 100;
      return {
        id: c.id,
        customer_name: c.customer_name,
        mobile: c.mobile || '',
        whatsapp_number: c.whatsapp_number || c.mobile || '',
        gstin: c.gstin || '',
        billing_address: c.billing_address || '',
        net_balance: netBalance,
        last_payment_date: c.last_payment_date || null,
        last_payment_amount: Number(c.last_payment_paise || 0) / 100,
        promised_date: null,
        is_ptp_overdue: false,
      };
    });
    if (q) {
      customers = customers.filter(
        (c) =>
          String(c.customer_name).toLowerCase().includes(q) ||
          String(c.mobile).toLowerCase().includes(q)
      );
    }
    if (filter === 'due') {
      customers = customers.filter((c) => c.net_balance > 0);
    } else if (filter === 'advance') {
      customers = customers.filter((c) => c.net_balance < 0);
    }
    return json({ success: true, business: biz || {}, customers });
  }

  // WhatsApp Reminder Log
  if (path === '/api/accounts/whatsapp-log.php' && request.method === 'POST') {
    const b = (await request.json().catch(() => ({}))) as Record<string, unknown>;
    await db
      .prepare(
        "INSERT INTO audit_logs (company_id, user_name, role_name, module_name, action_type, summary) VALUES (?, 'System', 'Accountant', 'accounts', 'WHATSAPP_REMINDER', ?)"
      )
      .bind(companyId, `WhatsApp reminder logged for customer #${b.customer_id || 'N/A'}`)
      .run()
      .catch(() => null);
    return json({ success: true });
  }

  // Customer Ledger
  if (path === '/api/accounts/ledger.php') {
    if (request.method === 'GET') {
      const customerId = Number(url.searchParams.get('customer_id') || 0);
      if (!customerId) {
        return json({ success: true, data: [], transactions: [] });
      }
      const [biz, cust, invRes, payRes] = await Promise.all([
        db.prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
        db
          .prepare('SELECT id, name AS customer_name, phone AS mobile, phone AS whatsapp_number, gstin, address AS billing_address FROM customers WHERE id = ? AND company_id = ? LIMIT 1')
          .bind(customerId, companyId)
          .first<Record<string, unknown>>(),
        db
          .prepare("SELECT id, invoice_number AS ref_no, invoice_date AS txn_date, total_paise, status FROM invoices WHERE company_id = ? AND customer_id = ? AND status = 'FINALIZED' ORDER BY invoice_date ASC, id ASC")
          .bind(companyId, customerId)
          .all(),
        db
          .prepare('SELECT id, payment_date AS txn_date, amount_paise, mode AS payment_mode, reference, remarks FROM payments WHERE company_id = ? AND customer_id = ? ORDER BY payment_date ASC, id ASC')
          .bind(companyId, customerId)
          .all(),
      ]);
      if (!cust) {
        return json({ success: false, error: 'Customer not found.' }, 404);
      }
      const txns: Array<Record<string, unknown>> = [];
      let periodDebits = 0;
      let periodCredits = 0;
      let pendingChequesTotal = 0;

      for (const inv of (invRes.results || []) as Array<Record<string, unknown>>) {
        const amt = Number(inv.total_paise || 0) / 100;
        periodDebits += amt;
        txns.push({
          id: `inv-${inv.id}`,
          txn_date: inv.txn_date,
          txn_type: 'INVOICE',
          reference_no: inv.ref_no,
          description: `Tax Invoice ${inv.ref_no}`,
          debit: amt,
          credit: 0,
          payment_mode: '',
          cheque_status: '',
          is_cancelled: 0,
        });
      }
      for (const pay of (payRes.results || []) as Array<Record<string, unknown>>) {
        const amt = Number(pay.amount_paise || 0) / 100;
        periodCredits += amt;
        const mode = String(pay.payment_mode || 'BANK').toUpperCase();
        if (mode === 'CHEQUE') pendingChequesTotal += amt;
        txns.push({
          id: pay.id,
          txn_date: pay.txn_date,
          txn_type: 'PAYMENT',
          reference_no: pay.reference || `PAY-${pay.id}`,
          description: pay.remarks || `Payment received (${mode})`,
          debit: 0,
          credit: amt,
          payment_mode: mode,
          cheque_status: mode === 'CHEQUE' ? 'PENDING' : '',
          is_cancelled: 0,
        });
      }
      txns.sort((a, b) => String(a.txn_date).localeCompare(String(b.txn_date)));
      let running = 0;
      for (const t of txns) {
        running += Number(t.debit || 0) - Number(t.credit || 0);
        t.running_balance = running;
      }
      return json({
        success: true,
        customer: cust,
        business: biz || {},
        opening_balance: 0,
        period_debits: periodDebits,
        period_credits: periodCredits,
        pending_cheques_total: pendingChequesTotal,
        net_balance: periodDebits - periodCredits,
        transactions: txns,
      });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const customerId = Number(b.customer_id || 0);
      const amountPaise = b.amount_paise !== undefined ? Number(b.amount_paise) : Math.round(Number(b.amount || 0) * 100);
      if (!customerId || amountPaise <= 0) {
        return json({ success: false, error: 'Customer and positive amount are required.' }, 422);
      }
      const res = await db
        .prepare('INSERT INTO payments (company_id, customer_id, payment_date, amount_paise, mode, reference, remarks) VALUES (?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, customerId, b.txn_date || b.payment_date || new Date().toISOString().slice(0, 10), amountPaise, b.payment_mode || b.mode || 'CASH', b.reference_no || b.reference || null, b.remarks || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
    if (request.method === 'DELETE') {
      const b = (await request.json().catch(() => ({}))) as Record<string, unknown>;
      const id = Number(url.searchParams.get('id') || b.id || 0);
      if (id) {
        await db.prepare('DELETE FROM payments WHERE id = ? AND company_id = ?').bind(id, companyId).run();
      }
      return json({ success: true });
    }
  }

  // Quotations (supports both /api/commercial/quotations.php and /api/v1/quotations)
  if (path === '/api/commercial/quotations.php' || path === '/api/v1/quotations') {
    if (request.method === 'GET') {
      const [biz, rows] = await Promise.all([
        db.prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
        db
          .prepare(
            `SELECT q.*, c.name AS customer_name, c.phone AS customer_phone, c.gstin AS customer_gstin, c.address AS customer_address
             FROM quotations q
             LEFT JOIN customers c ON c.id = q.customer_id
             WHERE q.company_id = ?
             ORDER BY q.id DESC LIMIT 100`
          )
          .bind(companyId)
          .all(),
      ]);
      return json({ success: true, business: biz || {}, data: rows.results || [], quotations: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const qty = Number(b.quantity || 0);
      const rateInr = Number(b.rate_inr || 0);
      const gstRate = Number(b.gst_rate ?? 5);
      const computedPaise = qty > 0 && rateInr > 0 ? Math.round(qty * rateInr * (1 + gstRate / 100) * 100) : 0;
      const totalPaise = Number(b.total_paise || computedPaise || 0);
      const quoteNo = String(b.quote_number || `QT-${Date.now().toString().slice(-6)}`);
      const quoteDate = String(b.quote_date || new Date().toISOString().slice(0, 10));
      const res = await db
        .prepare('INSERT INTO quotations (company_id, quote_number, customer_id, quote_date, total_paise, status) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, quoteNo, Number(b.customer_id), quoteDate, totalPaise, b.status || 'SENT')
        .run();
      return json(
        {
          success: true,
          data: {
            id: res.meta.last_row_id,
            quote_number: quoteNo,
            quote_date: quoteDate,
            customer_id: Number(b.customer_id),
            total_paise: totalPaise,
            status: b.status || 'SENT',
            quantity: qty,
            rate_inr: rateInr,
            gst_rate: gstRate,
            material_name: b.material_name || 'Crushed Aggregate',
            notes: b.notes || '',
          },
        },
        201
      );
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
