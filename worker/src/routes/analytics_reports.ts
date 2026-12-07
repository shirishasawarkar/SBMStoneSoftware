import type { SessionContext } from '../index';

function csvEscape(v: unknown): string {
  const s = String(v ?? '');
  return /[",\n\r]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
}

function toCsv(columns: string[], rows: unknown[][]): string {
  return [columns.map(csvEscape).join(','), ...rows.map((r) => r.map(csvEscape).join(','))].join('\n');
}

export async function handleAnalyticsReportsRoutes(
  path: string,
  url: URL,
  request: Request,
  db: D1Database,
  session: SessionContext,
  json: (data: unknown, status?: number) => Response
): Promise<Response | null> {
  const companyId = session.companyId;

  // Owner P&L Analytics
  if (path === '/api/analytics/pnl.php' && request.method === 'GET') {
    const today = new Date().toISOString().slice(0, 10);
    const from = url.searchParams.get('from') || `${today.slice(0, 7)}-01`;
    const to = url.searchParams.get('to') || today;

    const [dispRow, inwRow, fuelRow, cashExpRow, ovhRow, dailyRows, matRows, custRows] = await Promise.all([
      db
        .prepare(
          `SELECT COALESCE(SUM(net_weight_kg), 0) AS kg, COALESCE(SUM(total_amount_paise), 0) AS rev_p
           FROM weighbridge_dispatches WHERE company_id = ? AND date(created_at) BETWEEN ? AND ?`
        )
        .bind(companyId, from, to)
        .first<{ kg: number; rev_p: number }>(),
      db
        .prepare(
          `SELECT COALESCE(SUM(net_weight_kg), 0) AS kg
           FROM weighbridge_inwards WHERE company_id = ? AND date(created_at) BETWEEN ? AND ?`
        )
        .bind(companyId, from, to)
        .first<{ kg: number }>(),
      db
        .prepare('SELECT COALESCE(SUM(cost_paise), 0) AS p FROM fuel_logs WHERE company_id = ? AND log_date BETWEEN ? AND ?')
        .bind(companyId, from, to)
        .first<{ p: number }>(),
      db
        .prepare("SELECT COALESCE(SUM(amount_paise), 0) AS p FROM cashbook_entries WHERE company_id = ? AND entry_type = 'EXPENSE' AND entry_date BETWEEN ? AND ?")
        .bind(companyId, from, to)
        .first<{ p: number }>(),
      db
        .prepare('SELECT COALESCE(SUM(amount), 0) AS amt FROM overheads WHERE company_id = ? AND cost_month = ?')
        .bind(companyId, from.slice(0, 7))
        .first<{ amt: number }>()
        .catch(() => ({ amt: 0 })),
      db
        .prepare(
          `SELECT date(created_at) AS dt, ROUND(SUM(net_weight_kg)/1000.0, 2) AS mt, ROUND(SUM(total_amount_paise)/100.0, 0) AS revenue
           FROM weighbridge_dispatches WHERE company_id = ? AND date(created_at) BETWEEN ? AND ?
           GROUP BY date(created_at) ORDER BY dt ASC`
        )
        .bind(companyId, from, to)
        .all(),
      db
        .prepare(
          `SELECT m.name AS material_name,
                  ROUND(SUM(d.net_weight_kg)/1000.0, 2) AS dispatched_mt,
                  ROUND(SUM(d.total_amount_paise)/100.0, 0) AS total_value
           FROM weighbridge_dispatches d
           JOIN materials m ON m.id = d.material_id
           WHERE d.company_id = ? AND date(d.created_at) BETWEEN ? AND ?
           GROUP BY m.id, m.name ORDER BY dispatched_mt DESC`
        )
        .bind(companyId, from, to)
        .all(),
      db
        .prepare(
          `SELECT c.name AS customer_name,
                  ROUND(SUM(d.net_weight_kg)/1000.0, 2) AS dispatched_mt,
                  ROUND(SUM(d.total_amount_paise)/100.0, 0) AS total_billed
           FROM weighbridge_dispatches d
           JOIN customers c ON c.id = d.customer_id
           WHERE d.company_id = ? AND date(d.created_at) BETWEEN ? AND ?
           GROUP BY c.id, c.name ORDER BY total_billed DESC LIMIT 10`
        )
        .bind(companyId, from, to)
        .all(),
    ]);

    const totalMt = Number(dispRow?.kg || 0) / 1000;
    const totalRev = Number(dispRow?.rev_p || 0) / 100;
    const inwardMt = Number(inwRow?.kg || 0) / 1000;
    const fuelCost = Number(fuelRow?.p || 0) / 100;
    const siteExp = Number(cashExpRow?.p || 0) / 100;
    const overheads = Number(ovhRow?.amt || 0);
    const totalOperatingCost = fuelCost + siteExp + overheads;
    const netProfit = totalRev - totalOperatingCost;
    const avgRealization = totalMt > 0 ? Math.round(totalRev / totalMt) : 0;
    const costPerMt = totalMt > 0 ? Math.round(totalOperatingCost / totalMt) : 0;
    const marginPerMt = totalMt > 0 ? Math.round(netProfit / totalMt) : 0;
    const marginPct = totalRev > 0 ? Number(((netProfit / totalRev) * 100).toFixed(1)) : 0;

    const matPerf = ((matRows.results || []) as Array<Record<string, unknown>>).map((m) => {
      const mt = Number(m.dispatched_mt || 0);
      const val = Number(m.total_value || 0);
      return {
        material_name: m.material_name,
        dispatched_mt: mt,
        share_pct: totalMt > 0 ? Number(((mt / totalMt) * 100).toFixed(1)) : 0,
        avg_rate_mt: mt > 0 ? Number((val / mt).toFixed(2)) : 0,
        total_value: val,
      };
    });

    return json({
      success: true,
      kpis: {
        total_revenue: Math.round(totalRev),
        total_mt: Number(totalMt.toFixed(2)),
        avg_realization_per_mt: avgRealization,
        total_cost_per_mt: costPerMt,
        total_operating_cost: Math.round(totalOperatingCost),
        net_margin_per_mt: marginPerMt,
        profit_margin_pct: marginPct,
        net_profit: Math.round(netProfit),
        inward_mt: Number(inwardMt.toFixed(2)),
      },
      cost_breakdown: [
        { label: 'Diesel & Fuel', amount: Math.round(fuelCost), per_mt: totalMt > 0 ? fuelCost / totalMt : 0 },
        { label: 'Site Cash Expenses', amount: Math.round(siteExp), per_mt: totalMt > 0 ? siteExp / totalMt : 0 },
        { label: 'Monthly Overheads', amount: Math.round(overheads), per_mt: totalMt > 0 ? overheads / totalMt : 0 },
      ],
      daily_trend: dailyRows.results || [],
      material_performance: matPerf,
      top_customers: custRows.results || [],
    });
  }

  // Overheads
  if (path === '/api/analytics/overheads.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM overheads WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO overheads (company_id, cost_month, category, description, amount) VALUES (?, ?, ?, ?, ?)')
        .bind(companyId, String(b.cost_month || new Date().toISOString().slice(0, 7)), String(b.category || 'GENERAL'), String(b.description || ''), Number(b.amount || 0))
        .run();
      return json({ success: true, id: res.meta.last_row_id }, 201);
    }
  }

  // Daily Closing
  if (path === '/api/analytics/daily-closing.php' && request.method === 'GET') {
    const dt = url.searchParams.get('date') || new Date().toISOString().slice(0, 10);
    const [inw, disp, cashIn, cashOut, fuel, app, rec] = await Promise.all([
      db.prepare('SELECT COALESCE(SUM(net_weight_kg), 0) AS kg FROM weighbridge_inwards WHERE company_id = ? AND date(created_at) = ?').bind(companyId, dt).first<{ kg: number }>(),
      db.prepare('SELECT COALESCE(SUM(net_weight_kg), 0) AS kg, COALESCE(SUM(total_amount_paise), 0) AS p FROM weighbridge_dispatches WHERE company_id = ? AND date(created_at) = ?').bind(companyId, dt).first<{ kg: number; p: number }>(),
      db.prepare("SELECT COALESCE(SUM(amount_paise), 0) AS p FROM cashbook_entries WHERE company_id = ? AND entry_type = 'RECEIPT' AND entry_date = ?").bind(companyId, dt).first<{ p: number }>(),
      db.prepare("SELECT COALESCE(SUM(amount_paise), 0) AS p FROM cashbook_entries WHERE company_id = ? AND entry_type = 'EXPENSE' AND entry_date = ?").bind(companyId, dt).first<{ p: number }>(),
      db.prepare('SELECT COALESCE(SUM(liters), 0) AS l FROM fuel_logs WHERE company_id = ? AND log_date = ?').bind(companyId, dt).first<{ l: number }>(),
      db.prepare("SELECT COUNT(*) AS c FROM approval_requests WHERE company_id = ? AND status = 'PENDING'").bind(companyId).first<{ c: number }>().catch(() => ({ c: 0 })),
      db.prepare("SELECT (SELECT COALESCE(SUM(total_paise),0) FROM invoices WHERE company_id=? AND status='FINALIZED') - (SELECT COALESCE(SUM(amount_paise),0) FROM payments WHERE company_id=? AND customer_id IS NOT NULL) AS net").bind(companyId, companyId).first<{ net: number }>(),
    ]);

    const collected = Number(cashIn?.p || 0) / 100;
    const expenses = Number(cashOut?.p || 0) / 100;
    return json({
      success: true,
      closing: {
        date: dt,
        inward_mt: (Number(inw?.kg || 0) / 1000).toFixed(2),
        dispatched_mt: (Number(disp?.kg || 0) / 1000).toFixed(2),
        total_sales: Math.round(Number(disp?.p || 0) / 100),
        cash_collected: Math.round(collected),
        cash_expenses: Math.round(expenses),
        net_cash_in_hand: Math.round(collected - expenses),
        diesel_issued_l: Number(fuel?.l || 0),
        diesel_anomalies: 0,
        pending_approvals: app?.c ?? 0,
        total_receivables: Math.max(0, Math.round(Number(rec?.net || 0) / 100)),
      },
    });
  }

  // Approvals
  if (path === '/api/analytics/approvals.php') {
    if (request.method === 'GET') {
      const status = (url.searchParams.get('status') || 'PENDING').toUpperCase();
      const [rows, pend] = await Promise.all([
        db.prepare('SELECT * FROM approval_requests WHERE company_id = ? AND status = ? ORDER BY id DESC LIMIT 100').bind(companyId, status).all(),
        db.prepare("SELECT COUNT(*) AS c FROM approval_requests WHERE company_id = ? AND status = 'PENDING'").bind(companyId).first<{ c: number }>(),
      ]);
      return json({ success: true, pending_count: pend?.c ?? 0, requests: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO approval_requests (company_id, request_type, module_name, reference_no, requested_amount, reason, requested_by_name) VALUES (?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, String(b.request_type || 'GENERAL'), String(b.module_name || 'operations'), b.reference_no || null, Number(b.requested_amount || 0), String(b.reason || ''), session.roleCode || 'Staff')
        .run();
      return json({ success: true, id: res.meta.last_row_id }, 201);
    }
    if (request.method === 'PUT') {
      const b = (await request.json()) as Record<string, unknown>;
      const id = Number(b.id || 0);
      const nextStatus = String(b.status || 'APPROVED').toUpperCase();
      if (!id) return json({ success: false, error: 'id is required.' }, 422);

      const reqRow = await db
        .prepare('SELECT * FROM approval_requests WHERE id = ? AND company_id = ? LIMIT 1')
        .bind(id, companyId)
        .first<Record<string, unknown>>();
      if (!reqRow) return json({ success: false, error: 'Approval request not found.' }, 404);

      if (String(reqRow.request_type || '') === 'BUSINESS_DOC_UPDATE') {
        if (!session.isSuperAdmin) {
          return json({ success: false, error: { code: 'FORBIDDEN', message: 'Only Super Admin can approve or reject business & document updates.' } }, 403);
        }
        if (nextStatus === 'APPROVED' && reqRow.payload_json) {
          try {
            const payload = JSON.parse(String(reqRow.payload_json)) as {
              fields?: Record<string, string>;
              logo_data?: string | null;
              doc?: { title?: string; category?: string; expiry_date?: string | null; renewal_status?: string; file_name?: string | null; file_data?: string | null } | null;
            };
            const fields = payload.fields || {};
            const existing = await db.prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>();
            const finalLogo = payload.logo_data || existing?.logo_path || null;
            if (Object.keys(fields).length > 0 || payload.logo_data) {
              await db
                .prepare(
                  `INSERT INTO business_settings (
                     company_id, legal_name, trade_name, financial_year, phone, email, gstin, pan,
                     default_gst_rate, default_payment_terms, bank_name, account_number, ifsc_code, upi_id, logo_path,
                     plant_name, address, capacity_tph, gps_pin, diesel_opening_liters,
                     crusher_license_expiry, pollution_cto_expiry, mining_lease_expiry
                   ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                   ON CONFLICT(company_id) DO UPDATE SET
                     legal_name = excluded.legal_name, trade_name = excluded.trade_name, financial_year = excluded.financial_year,
                     phone = excluded.phone, email = excluded.email, gstin = excluded.gstin, pan = excluded.pan,
                     default_gst_rate = excluded.default_gst_rate, default_payment_terms = excluded.default_payment_terms,
                     bank_name = excluded.bank_name, account_number = excluded.account_number, ifsc_code = excluded.ifsc_code,
                     upi_id = excluded.upi_id, logo_path = excluded.logo_path, plant_name = excluded.plant_name,
                     address = excluded.address, capacity_tph = excluded.capacity_tph, gps_pin = excluded.gps_pin,
                     diesel_opening_liters = excluded.diesel_opening_liters, crusher_license_expiry = excluded.crusher_license_expiry,
                     pollution_cto_expiry = excluded.pollution_cto_expiry, mining_lease_expiry = excluded.mining_lease_expiry`
                )
                .bind(
                  companyId,
                  fields.legal_name ?? existing?.legal_name ?? '',
                  fields.trade_name ?? existing?.trade_name ?? '',
                  fields.financial_year ?? existing?.financial_year ?? '2026-27',
                  fields.phone ?? existing?.phone ?? '',
                  fields.email ?? existing?.email ?? '',
                  fields.gstin ?? existing?.gstin ?? '',
                  fields.pan ?? existing?.pan ?? '',
                  fields.default_gst_rate ?? existing?.default_gst_rate ?? '18',
                  fields.default_payment_terms ?? existing?.default_payment_terms ?? '',
                  fields.bank_name ?? existing?.bank_name ?? '',
                  fields.account_number ?? existing?.account_number ?? '',
                  fields.ifsc_code ?? existing?.ifsc_code ?? '',
                  fields.upi_id ?? existing?.upi_id ?? '',
                  finalLogo,
                  fields.plant_name ?? existing?.plant_name ?? '',
                  fields.address ?? existing?.address ?? '',
                  fields.capacity_tph ?? existing?.capacity_tph ?? '',
                  fields.gps_pin ?? existing?.gps_pin ?? '',
                  fields.diesel_opening_liters ?? existing?.diesel_opening_liters ?? '',
                  fields.crusher_license_expiry ?? existing?.crusher_license_expiry ?? '',
                  fields.pollution_cto_expiry ?? existing?.pollution_cto_expiry ?? '',
                  fields.mining_lease_expiry ?? existing?.mining_lease_expiry ?? ''
                )
                .run();
            }
            if (payload.doc?.title) {
              await db
                .prepare('INSERT INTO compliance_documents (company_id, title, category, expiry_date, renewal_status, file_name, file_data) VALUES (?, ?, ?, ?, ?, ?, ?)')
                .bind(
                  companyId,
                  payload.doc.title,
                  payload.doc.category || 'LICENSE',
                  payload.doc.expiry_date || null,
                  payload.doc.renewal_status || 'NONE',
                  payload.doc.file_name || null,
                  payload.doc.file_data || null
                )
                .run();
            }
          } catch {}
        }
      }

      await db
        .prepare('UPDATE approval_requests SET status = ?, review_notes = ?, reviewed_by_name = ? WHERE id = ? AND company_id = ?')
        .bind(nextStatus, b.review_notes || null, session.isSuperAdmin ? 'Super Admin' : (session.roleCode || 'Owner'), id, companyId)
        .run();
      await db
        .prepare("INSERT INTO audit_logs (company_id, user_name, role_name, module_name, action_type, summary) VALUES (?, ?, ?, 'settings', ?, ?)")
        .bind(companyId, session.isSuperAdmin ? 'Super Admin' : 'Owner', session.isSuperAdmin ? 'Super Admin' : 'Owner', `APPROVAL_${nextStatus}`, `Approval #${id} (${reqRow.reference_no || reqRow.request_type}) marked ${nextStatus}`)
        .run()
        .catch(() => null);
      return json({ success: true, status: nextStatus });
    }
  }

  // Audit Logs
  if (path === '/api/analytics/audit-logs.php' && request.method === 'GET') {
    const mod = (url.searchParams.get('module') || '').trim();
    const actionType = (url.searchParams.get('action_type') || '').trim();
    const q = (url.searchParams.get('q') || '').trim().toLowerCase();
    const isCsv = url.searchParams.get('export') === 'csv';

    const rowsRes = await db.prepare('SELECT * FROM audit_logs WHERE company_id = ? ORDER BY id DESC LIMIT 200').bind(companyId).all();
    let logs = (rowsRes.results || []) as Array<Record<string, unknown>>;
    if (mod) logs = logs.filter((l) => String(l.module_name || '') === mod);
    if (actionType) logs = logs.filter((l) => String(l.action_type || '') === actionType);
    if (q) logs = logs.filter((l) => JSON.stringify(l).toLowerCase().includes(q));

    if (isCsv) {
      const cols = ['Time', 'User', 'Role', 'Module', 'Action', 'Summary'];
      const rows = logs.map((l) => [l.created_at, l.user_name, l.role_name, l.module_name, l.action_type, l.summary]);
      return new Response('\uFEFF' + toCsv(cols, rows), {
        headers: {
          'Content-Type': 'text/csv; charset=utf-8',
          'Content-Disposition': 'attachment; filename="audit-logs.csv"',
        },
      });
    }
    return json({ success: true, logs });
  }

  // Reports Export
  if (path === '/api/reports/export.php' && request.method === 'GET') {
    const type = (url.searchParams.get('type') || 'dispatches').trim();
    const today = new Date().toISOString().slice(0, 10);
    const from = url.searchParams.get('from') || `${today.slice(0, 7)}-01`;
    const to = url.searchParams.get('to') || today;
    const format = url.searchParams.get('format') || 'json';

    let title = 'Report';
    let columns: string[] = [];
    let rows: unknown[][] = [];
    let summary: Record<string, string | number> = {};

    if (type === 'dispatches') {
      title = 'Weighbridge Dispatches';
      columns = ['Slip No', 'Date', 'Vehicle', 'Customer', 'Material', 'Net (MT)', 'Amount (INR)', 'Status'];
      const res = await db
        .prepare(
          `SELECT d.slip_number, d.created_at, d.vehicle_number, c.name AS customer_name, m.name AS material_name, d.net_weight_kg, d.total_amount_paise, d.status
           FROM weighbridge_dispatches d
           LEFT JOIN customers c ON c.id = d.customer_id
           LEFT JOIN materials m ON m.id = d.material_id
           WHERE d.company_id = ? AND date(d.created_at) BETWEEN ? AND ?
           ORDER BY d.id DESC`
        )
        .bind(companyId, from, to)
        .all();
      const list = (res.results || []) as Array<Record<string, unknown>>;
      let totalMt = 0;
      let totalInr = 0;
      rows = list.map((r) => {
        const mt = Number(r.net_weight_kg || 0) / 1000;
        const inr = Math.round(Number(r.total_amount_paise || 0) / 100);
        totalMt += mt;
        totalInr += inr;
        return [r.slip_number, String(r.created_at || '').slice(0, 10), r.vehicle_number, r.customer_name || '-', r.material_name || '-', mt.toFixed(3), inr, r.status];
      });
      summary = { 'Total Trips': list.length, 'Total Tonnage (MT)': totalMt.toFixed(2), 'Total Value (INR)': totalInr };
    } else if (type === 'production') {
      title = 'Crusher Production Shifts';
      columns = ['Date', 'Shift', 'Machine', 'Input (MT)', 'Output (MT)', 'Yield %', 'Status'];
      const res = await db
        .prepare(
          `SELECT ps.shift_date, ps.shift_name, m.name AS machine_name, ps.input_mt, ps.output_mt, ps.status
           FROM production_shifts ps LEFT JOIN machines m ON m.id = ps.machine_id
           WHERE ps.company_id = ? AND ps.shift_date BETWEEN ? AND ? ORDER BY ps.shift_date DESC`
        )
        .bind(companyId, from, to)
        .all();
      const list = (res.results || []) as Array<Record<string, unknown>>;
      let totalOut = 0;
      rows = list.map((r) => {
        const inp = Number(r.input_mt || 0);
        const outp = Number(r.output_mt || 0);
        totalOut += outp;
        const yld = inp > 0 ? ((outp / inp) * 100).toFixed(1) + '%' : '0%';
        return [r.shift_date, r.shift_name, r.machine_name || '-', inp, outp, yld, r.status];
      });
      summary = { Shifts: list.length, 'Total Output (MT)': totalOut.toFixed(2) };
    } else if (type === 'invoices' || type === 'gst_summary') {
      title = 'GST Invoices Register';
      columns = ['Invoice No', 'Date', 'Customer', 'Taxable (INR)', 'CGST', 'SGST', 'Total (INR)', 'Status'];
      const res = await db
        .prepare(
          `SELECT inv.*, c.name AS customer_name FROM invoices inv LEFT JOIN customers c ON c.id = inv.customer_id
           WHERE inv.company_id = ? AND inv.invoice_date BETWEEN ? AND ? ORDER BY inv.id DESC`
        )
        .bind(companyId, from, to)
        .all();
      const list = (res.results || []) as Array<Record<string, unknown>>;
      let totalVal = 0;
      rows = list.map((r) => {
        const tot = Math.round(Number(r.total_paise || 0) / 100);
        const gst = Math.round(Number(r.gst_paise || 0) / 100);
        const cgst = Math.round(gst / 2);
        const sgst = gst - cgst;
        totalVal += tot;
        return [r.invoice_number, r.invoice_date, r.customer_name || '-', Math.round(Number(r.subtotal_paise || 0) / 100), cgst, sgst, tot, r.status];
      });
      summary = { Invoices: list.length, 'Total Billed (INR)': totalVal };
    } else {
      title = 'Cashbook & Diesel Summary';
      columns = ['Date', 'Type', 'Amount (INR)', 'Description'];
      const res = await db
        .prepare('SELECT entry_date, entry_type, amount_paise, description FROM cashbook_entries WHERE company_id = ? AND entry_date BETWEEN ? AND ? ORDER BY id DESC')
        .bind(companyId, from, to)
        .all();
      const list = (res.results || []) as Array<Record<string, unknown>>;
      rows = list.map((r) => [r.entry_date, r.entry_type, Math.round(Number(r.amount_paise || 0) / 100), r.description || '-']);
      summary = { Entries: list.length };
    }

    if (format === 'csv') {
      return new Response('\uFEFF' + toCsv(columns, rows), {
        headers: {
          'Content-Type': 'text/csv; charset=utf-8',
          'Content-Disposition': `attachment; filename="${type}-${from}-to-${to}.csv"`,
        },
      });
    }

    return json({ success: true, title, from, to, summary, columns, rows });
  }

  return null;
}
