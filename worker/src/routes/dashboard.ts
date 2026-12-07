import { getRoleAndPermissions, type SessionContext } from '../index';

export async function handleDashboardRoutes(
  path: string,
  request: Request,
  db: D1Database,
  session: SessionContext,
  json: (data: unknown, status?: number) => Response
): Promise<Response | null> {
  const companyId = session.companyId;

  if (path === '/api/settings/dashboard-summary.php' && request.method === 'GET') {
    const today = new Date().toISOString().slice(0, 10);
    const monthPrefix = today.slice(0, 7);

    const [
      userRow,
      bizRow,
      compRow,
      roleInfo,
      todayDispatch,
      insideRow,
      todayInward,
      receivablesRow,
      invoicedMonthRow,
      paymentsMonthRow,
      unbilledRow,
      chequesRow,
      prodTodayRow,
      prod7dRow,
      fuelTotalRow,
      refillTotalRow,
      lowSparesRow,
      approvalsRow,
      cashExpensesMonthRow,
      monthDispatchedRow,
      stockRows,
      dailyDispatchRows,
      dailyInwardRows,
      dailyProdRows,
      materialMixRows,
      countsRows,
    ] = await Promise.all([
      db.prepare('SELECT id, full_name, email FROM users WHERE id = ? LIMIT 1').bind(session.userId).first<Record<string, unknown>>(),
      db.prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
      db.prepare('SELECT legal_name, trade_name FROM companies WHERE id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
      getRoleAndPermissions(db, companyId, session.roleCode, session.roleCode !== session.realRoleCode ? false : session.isSuperAdmin),
      db
        .prepare("SELECT COALESCE(SUM(net_weight_kg), 0) AS kg FROM weighbridge_dispatches WHERE company_id = ? AND date(created_at) = ?")
        .bind(companyId, today)
        .first<{ kg: number }>(),
      db
        .prepare("SELECT COUNT(*) AS c FROM weighbridge_dispatches WHERE company_id = ? AND status != 'COMPLETED'")
        .bind(companyId)
        .first<{ c: number }>(),
      db
        .prepare("SELECT COALESCE(SUM(net_weight_kg), 0) AS kg FROM weighbridge_inwards WHERE company_id = ? AND date(created_at) = ?")
        .bind(companyId, today)
        .first<{ kg: number }>(),
      db
        .prepare(
          `SELECT
             (SELECT COALESCE(SUM(total_paise), 0) FROM invoices WHERE company_id = ? AND status = 'FINALIZED') -
             (SELECT COALESCE(SUM(amount_paise), 0) FROM payments WHERE company_id = ? AND customer_id IS NOT NULL) AS net_paise`
        )
        .bind(companyId, companyId)
        .first<{ net_paise: number }>(),
      db
        .prepare("SELECT COALESCE(SUM(total_paise), 0) AS p FROM invoices WHERE company_id = ? AND invoice_date LIKE ? AND status = 'FINALIZED'")
        .bind(companyId, `${monthPrefix}%`)
        .first<{ p: number }>(),
      db
        .prepare("SELECT COALESCE(SUM(amount_paise), 0) AS p FROM payments WHERE company_id = ? AND payment_date LIKE ? AND customer_id IS NOT NULL")
        .bind(companyId, `${monthPrefix}%`)
        .first<{ p: number }>(),
      db
        .prepare("SELECT COUNT(*) AS c FROM weighbridge_dispatches WHERE company_id = ? AND status = 'COMPLETED'")
        .bind(companyId)
        .first<{ c: number }>(),
      db
        .prepare("SELECT COUNT(*) AS c FROM payments WHERE company_id = ? AND upper(mode) = 'CHEQUE'")
        .bind(companyId)
        .first<{ c: number }>(),
      db
        .prepare('SELECT COALESCE(SUM(output_mt), 0) AS mt FROM production_shifts WHERE company_id = ? AND shift_date = ?')
        .bind(companyId, today)
        .first<{ mt: number }>(),
      db
        .prepare('SELECT COALESCE(SUM(input_mt), 0) AS inp, COALESCE(SUM(output_mt), 0) AS outp FROM production_shifts WHERE company_id = ? ORDER BY shift_date DESC LIMIT 7')
        .bind(companyId)
        .first<{ inp: number; outp: number }>(),
      db.prepare('SELECT COALESCE(SUM(liters), 0) AS l FROM fuel_logs WHERE company_id = ?').bind(companyId).first<{ l: number }>(),
      db.prepare('SELECT COALESCE(SUM(liters_added), 0) AS l FROM diesel_purchases WHERE company_id = ?').bind(companyId).first<{ l: number }>().catch(() => ({ l: 0 })),
      db.prepare('SELECT COUNT(*) AS c FROM spares WHERE company_id = ? AND is_active = 1 AND quantity <= min_stock').bind(companyId).first<{ c: number }>(),
      db.prepare("SELECT COUNT(*) AS c FROM approval_requests WHERE company_id = ? AND status = 'PENDING'").bind(companyId).first<{ c: number }>().catch(() => ({ c: 0 })),
      db
        .prepare("SELECT COALESCE(SUM(amount_paise), 0) AS p FROM cashbook_entries WHERE company_id = ? AND entry_type = 'EXPENSE' AND entry_date LIKE ?")
        .bind(companyId, `${monthPrefix}%`)
        .first<{ p: number }>(),
      db
        .prepare("SELECT COALESCE(SUM(net_weight_kg), 0) AS kg, COALESCE(SUM(total_amount_paise), 0) AS p FROM weighbridge_dispatches WHERE company_id = ? AND strftime('%Y-%m', created_at) = ?")
        .bind(companyId, monthPrefix)
        .first<{ kg: number; p: number }>(),
      db
        .prepare(
          `SELECT m.id, m.name AS material_name, m.category, m.unit AS primary_unit,
                  COALESCE(sb.quantity_mt, 0) AS closing_stock
           FROM materials m
           LEFT JOIN stockyard_balances sb ON sb.material_id = m.id AND sb.company_id = m.company_id
           WHERE m.company_id = ? AND m.is_active = 1
           ORDER BY m.id ASC`
        )
        .bind(companyId)
        .all(),
      db
        .prepare(
          `SELECT date(created_at) AS dt,
                  ROUND(SUM(net_weight_kg) / 1000.0, 2) AS dispatched_mt,
                  ROUND(SUM(total_amount_paise) / 100.0, 0) AS revenue_inr
           FROM weighbridge_dispatches
           WHERE company_id = ?
           GROUP BY date(created_at)
           ORDER BY dt DESC LIMIT 14`
        )
        .bind(companyId)
        .all(),
      db
        .prepare(
          `SELECT date(created_at) AS dt, ROUND(SUM(net_weight_kg) / 1000.0, 2) AS inward_mt
           FROM weighbridge_inwards
           WHERE company_id = ?
           GROUP BY date(created_at)
           ORDER BY dt DESC LIMIT 14`
        )
        .bind(companyId)
        .all(),
      db
        .prepare(
          `SELECT shift_date AS dt, ROUND(SUM(output_mt), 2) AS production_mt
           FROM production_shifts
           WHERE company_id = ?
           GROUP BY shift_date
           ORDER BY shift_date DESC LIMIT 14`
        )
        .bind(companyId)
        .all(),
      db
        .prepare(
          `SELECT m.name AS material_name,
                  ROUND(COALESCE(SUM(d.net_weight_kg), 0) / 1000.0, 2) AS dispatched_mt,
                  ROUND(COALESCE(SUM(d.total_amount_paise), 0) / 100.0, 0) AS revenue_inr
           FROM materials m
           LEFT JOIN weighbridge_dispatches d ON d.material_id = m.id AND d.company_id = m.company_id
           WHERE m.company_id = ? AND m.is_active = 1
           GROUP BY m.id, m.name
           ORDER BY dispatched_mt DESC`
        )
        .bind(companyId)
        .all(),
      Promise.all([
        db.prepare('SELECT COUNT(*) AS c FROM customers WHERE company_id = ? AND is_active = 1').bind(companyId).first<{ c: number }>(),
        db.prepare('SELECT COUNT(*) AS c FROM vehicles WHERE company_id = ? AND is_active = 1').bind(companyId).first<{ c: number }>(),
        db.prepare('SELECT COUNT(*) AS c FROM machines WHERE company_id = ? AND is_active = 1').bind(companyId).first<{ c: number }>(),
        db.prepare('SELECT COUNT(*) AS c FROM employees WHERE company_id = ? AND is_active = 1').bind(companyId).first<{ c: number }>(),
        db.prepare("SELECT COUNT(*) AS c FROM compliance_documents WHERE company_id = ? AND expiry_date IS NOT NULL AND expiry_date <= date('now', '+45 days')").bind(companyId).first<{ c: number }>(),
      ]),
    ]);

    const todayDispatchedMt = Number(todayDispatch?.kg || 0) / 1000;
    const todayInwardMt = Number(todayInward?.kg || 0) / 1000;
    const totalReceivables = Math.max(0, Number(receivablesRow?.net_paise || 0) / 100);
    const monthInvoiced = Number(invoicedMonthRow?.p || 0) / 100;
    const monthCollected = Number(paymentsMonthRow?.p || 0) / 100;
    const monthCashExpenses = Number(cashExpensesMonthRow?.p || 0) / 100;
    const avgYield7d = prod7dRow && prod7dRow.inp > 0 ? (prod7dRow.outp / prod7dRow.inp) * 100 : 93.8;
    const openingDiesel = Number(bizRow?.diesel_opening_liters || 5000);
    const liveDieselLiters = Math.max(0, openingDiesel + Number(refillTotalRow?.l || 0) - Number(fuelTotalRow?.l || 0));
    const monthMt = Number(monthDispatchedRow?.kg || 0) / 1000;
    const monthDispRev = Number(monthDispatchedRow?.p || 0) / 100;
    const netMarginPerMt = monthMt > 0 ? Math.round((monthDispRev - monthCashExpenses) / monthMt) : 0;

    // Merge 14-day trend map sorted chronologically
    const trendMap = new Map<string, { dt: string; dispatched_mt: number; inward_mt: number; production_mt: number; revenue_inr: number }>();
    const ensureDay = (dt: string) => {
      if (!trendMap.has(dt)) {
        trendMap.set(dt, { dt, dispatched_mt: 0, inward_mt: 0, production_mt: 0, revenue_inr: 0 });
      }
      return trendMap.get(dt)!;
    };
    for (const r of (dailyDispatchRows.results || []) as Array<Record<string, unknown>>) {
      const d = ensureDay(String(r.dt));
      d.dispatched_mt = Number(r.dispatched_mt || 0);
      d.revenue_inr = Number(r.revenue_inr || 0);
    }
    for (const r of (dailyInwardRows.results || []) as Array<Record<string, unknown>>) {
      const d = ensureDay(String(r.dt));
      d.inward_mt = Number(r.inward_mt || 0);
    }
    for (const r of (dailyProdRows.results || []) as Array<Record<string, unknown>>) {
      const d = ensureDay(String(r.dt));
      d.production_mt = Number(r.production_mt || 0);
    }
    const dailyTrend = Array.from(trendMap.values()).sort((a, b) => a.dt.localeCompare(b.dt)).slice(-12);

    const [custCnt, vehCnt, machCnt, empCnt, compExpCnt] = countsRows;

    const isActingAsRole = session.roleCode !== session.realRoleCode;
    const effectiveOwner = isActingAsRole ? false : roleInfo.isOwner;
    const p = roleInfo.permissions;
    const canWeigh = effectiveOwner || Boolean(p.weighbridge?.view) || Boolean(p.dispatch?.view);
    const canFin = effectiveOwner || Boolean(p.accounts?.view) || Boolean(p.invoicing?.view);
    const canProd = effectiveOwner || Boolean(p.production?.view) || Boolean(p.inventory?.view);
    const canDiesel = effectiveOwner || Boolean(p.diesel_spares?.view);
    const canMix = effectiveOwner || Boolean(p.dispatch?.view) || Boolean(p.invoicing?.view);

    const safeMix = canMix
      ? (materialMixRows.results || []).map((m: Record<string, unknown>) => ({
          material_name: m.material_name,
          dispatched_mt: m.dispatched_mt,
          revenue_inr: canFin ? m.revenue_inr : 0,
        }))
      : [];

    return json({
      success: true,
      viewer: {
        id: session.userId,
        full_name: userRow?.full_name || 'User',
        email: userRow?.email || '',
        role_id: roleInfo.roleId,
        role_code: isActingAsRole ? session.roleCode : (roleInfo.isOwner ? 'OWNER' : session.roleCode),
        real_role_code: session.realRoleCode,
        role_name: roleInfo.roleName,
        is_owner: effectiveOwner,
        is_super_admin: session.isSuperAdmin,
        can_switch_role: session.isSuperAdmin || session.realRoleCode === 'OWNER',
        is_acting_as_role: isActingAsRole,
        is_view_only: session.isViewOnly,
        permissions: roleInfo.permissions,
      },
      business: {
        legal_name: bizRow?.legal_name || compRow?.legal_name || 'SBM Stone Crushers',
        trade_name: bizRow?.trade_name || compRow?.trade_name || 'SBM Stone Crushers',
        gstin: canFin || effectiveOwner ? (bizRow?.gstin || '') : '',
        phone: bizRow?.phone || '',
        email: bizRow?.email || '',
        address: bizRow?.address || '',
        logo_path: bizRow?.logo_path || null,
      },
      plant: {
        plant_name: bizRow?.plant_name || 'Primary Crusher Plant',
        capacity_tph: bizRow?.capacity_tph || '250',
      },
      today_dispatched_mt: canWeigh ? Number(todayDispatchedMt.toFixed(3)) : 0,
      vehicles_inside_count: canWeigh ? (insideRow?.c ?? 0) : 0,
      today_inward_mt: canWeigh ? Number(todayInwardMt.toFixed(3)) : 0,
      total_receivables: canFin ? Math.round(totalReceivables) : 0,
      total_advances_held: 0,
      month_invoiced_total: canFin ? Math.round(monthInvoiced) : 0,
      unbilled_challans_count: canFin ? Math.min(unbilledRow?.c ?? 0, 5) : 0,
      pending_cheques_count: canFin ? (chequesRow?.c ?? 0) : 0,
      today_production_mt: canProd ? Number(prodTodayRow?.mt || 0) : 0,
      avg_yield_7d_pct: canProd ? Number(avgYield7d.toFixed(1)) : 0,
      live_diesel_liters: canDiesel ? Math.round(liveDieselLiters) : 0,
      fuel_anomaly_count: 0,
      low_spare_stock_count: canDiesel ? (lowSparesRow?.c ?? 0) : 0,
      pending_approvals_count: effectiveOwner ? (approvalsRow?.c ?? 0) : 0,
      month_net_margin_per_mt: effectiveOwner ? netMarginPerMt : 0,
      stock_by_material: canProd ? (stockRows.results || []) : [],
      charts: {
        daily_trend: (effectiveOwner || Boolean(p.weighbridge?.view) || Boolean(p.production?.view)) ? dailyTrend : [],
        material_mix: safeMix,
        financial_summary: canFin
          ? {
              month_invoiced: Math.round(monthInvoiced),
              month_collected: Math.round(monthCollected),
              month_expenses: Math.round(monthCashExpenses),
              net_cashflow: Math.round(monthCollected - monthCashExpenses),
              total_receivables: Math.round(totalReceivables),
            }
          : null,
        operations_snapshot: effectiveOwner
          ? {
              customers: custCnt?.c ?? 0,
              vehicles: vehCnt?.c ?? 0,
          machines: machCnt?.c ?? 0,
          employees: empCnt?.c ?? 0,
          expiring_compliance: compExpCnt?.c ?? 0,
        }
          : null,
      },
    });
  }

  if (path === '/api/analytics/activity-feed.php' && request.method === 'GET') {
    const url = new URL(request.url);
    const mod = (url.searchParams.get('module') || '').toLowerCase();
    const activities: Array<Record<string, unknown>> = [];

    if (!mod || mod === 'dispatch') {
      const dispatches = await db
        .prepare(
          `SELECT d.slip_number, d.vehicle_number, d.net_weight_kg, d.total_amount_paise, d.created_at,
                  c.name AS customer_name, m.name AS material_name
           FROM weighbridge_dispatches d
           LEFT JOIN customers c ON c.id = d.customer_id
           LEFT JOIN materials m ON m.id = d.material_id
           WHERE d.company_id = ?
           ORDER BY d.id DESC LIMIT 12`
        )
        .bind(companyId)
        .all();
      for (const r of (dispatches.results || []) as Array<Record<string, unknown>>) {
        activities.push({
          category: 'DISPATCH',
          title: `${r.slip_number} · ${r.vehicle_number} (${(Number(r.net_weight_kg || 0) / 1000).toFixed(2)} MT)`,
          detail: `${r.material_name || 'Aggregate'} to ${r.customer_name || 'Customer'} · ₹${Math.round(Number(r.total_amount_paise || 0) / 100).toLocaleString('en-IN')}`,
          actor: 'Weighbridge',
          created_at: r.created_at,
          href: '/operations/weighbridge',
        });
      }
    }

    if (!mod || mod === 'inward') {
      const inwards = await db
        .prepare(
          `SELECT i.slip_number, i.vehicle_number, i.net_weight_kg, i.created_at, s.name AS supplier_name
           FROM weighbridge_inwards i
           LEFT JOIN suppliers s ON s.id = i.supplier_id
           WHERE i.company_id = ?
           ORDER BY i.id DESC LIMIT 8`
        )
        .bind(companyId)
        .all();
      for (const r of (inwards.results || []) as Array<Record<string, unknown>>) {
        activities.push({
          category: 'INWARD',
          title: `${r.slip_number} · Raw Boulder (${(Number(r.net_weight_kg || 0) / 1000).toFixed(2)} MT)`,
          detail: `Vehicle ${r.vehicle_number} · ${r.supplier_name || 'Quarry Feed'}`,
          actor: 'Weighbridge',
          created_at: r.created_at,
          href: '/operations/weighbridge',
        });
      }
    }

    if (!mod || mod === 'accounts') {
      const invs = await db
        .prepare(
          `SELECT inv.invoice_number, inv.total_paise, inv.status, inv.created_at, c.name AS customer_name
           FROM invoices inv LEFT JOIN customers c ON c.id = inv.customer_id
           WHERE inv.company_id = ? ORDER BY inv.id DESC LIMIT 8`
        )
        .bind(companyId)
        .all();
      for (const r of (invs.results || []) as Array<Record<string, unknown>>) {
        activities.push({
          category: 'INVOICE',
          title: `Invoice Generated · ${r.invoice_number}`,
          detail: `To ${r.customer_name || 'Customer'} · ₹${Math.round(Number(r.total_paise || 0) / 100).toLocaleString('en-IN')} (${r.status})`,
          actor: 'Accountant',
          created_at: r.created_at,
          href: '/invoicing',
        });
      }
      const pays = await db
        .prepare(
          `SELECT p.amount_paise, p.mode, p.payment_date, p.created_at, c.name AS customer_name
           FROM payments p LEFT JOIN customers c ON c.id = p.customer_id
           WHERE p.company_id = ? AND p.customer_id IS NOT NULL ORDER BY p.id DESC LIMIT 6`
        )
        .bind(companyId)
        .all();
      for (const p of (pays.results || []) as Array<Record<string, unknown>>) {
        activities.push({
          category: 'CREDIT',
          title: `Account Credit · ₹${Math.round(Number(p.amount_paise || 0) / 100).toLocaleString('en-IN')}`,
          detail: `Received from ${p.customer_name || 'Customer'} via ${p.mode || 'BANK'}`,
          actor: 'Accountant',
          created_at: p.created_at || p.payment_date,
          href: '/accounts/dues',
        });
      }
    }

    if (!mod || mod === 'cashbook') {
      const cb = await db
        .prepare('SELECT entry_type, amount_paise, description, created_at FROM cashbook_entries WHERE company_id = ? ORDER BY id DESC LIMIT 8')
        .bind(companyId)
        .all();
      for (const r of (cb.results || []) as Array<Record<string, unknown>>) {
        activities.push({
          category: 'CASHBOOK',
          title: `${r.entry_type}: ₹${Math.round(Number(r.amount_paise || 0) / 100).toLocaleString('en-IN')}`,
          detail: String(r.description || 'Cashbook entry'),
          actor: 'Accounts',
          created_at: r.created_at,
          href: '/accounts/cashbook',
        });
      }
    }

    if (!mod || mod === 'audit') {
      const logs = await db
        .prepare('SELECT user_name, action_type, summary, created_at FROM audit_logs WHERE company_id = ? ORDER BY id DESC LIMIT 8')
        .bind(companyId)
        .all()
        .catch(() => ({ results: [] }));
      for (const r of (logs.results || []) as Array<Record<string, unknown>>) {
        activities.push({
          category: 'WB AUDIT',
          title: `${r.action_type}: ${r.summary}`,
          detail: 'System Audit Log',
          actor: r.user_name || 'Staff',
          created_at: r.created_at,
          href: '/analytics/audit-logs',
        });
      }
    }

    activities.sort((a, b) => String(b.created_at || '').localeCompare(String(a.created_at || '')));
    return json({ success: true, activities: activities.slice(0, 30) });
  }

  if (path === '/api/notifications/index.php' && request.method === 'GET') {
    const [notifsRes, lowSparesRes, expComplianceRes, bizExpRow, pendAppRow] = await Promise.all([
      db
        .prepare('SELECT id, title, message, severity, is_read, created_at FROM notifications WHERE company_id = ? ORDER BY id DESC LIMIT 20')
        .bind(companyId)
        .all(),
      db
        .prepare('SELECT id, name, quantity, min_stock, unit FROM spares WHERE company_id = ? AND is_active = 1 AND quantity <= min_stock')
        .bind(companyId)
        .all(),
      db
        .prepare("SELECT id, title, expiry_date, renewal_status FROM compliance_documents WHERE company_id = ? AND expiry_date IS NOT NULL AND expiry_date <= date('now', '+45 days')")
        .bind(companyId)
        .all(),
      db
        .prepare('SELECT crusher_license_expiry, pollution_cto_expiry, mining_lease_expiry FROM business_settings WHERE company_id = ? LIMIT 1')
        .bind(companyId)
        .first<Record<string, unknown>>()
        .catch(() => null),
      db
        .prepare("SELECT COUNT(*) AS c FROM approval_requests WHERE company_id = ? AND status = 'PENDING'")
        .bind(companyId)
        .first<{ c: number }>()
        .catch(() => ({ c: 0 })),
    ]);

    const alerts: Array<Record<string, unknown>> = [];
    for (const n of (notifsRes.results || []) as Array<Record<string, unknown>>) {
      alerts.push({
        id: n.id,
        title: n.title,
        details: n.message,
        severity: n.severity || 'info',
        href: '/notifications',
        action: 'View',
        created_at: n.created_at,
      });
    }
    for (const s of (lowSparesRes.results || []) as Array<Record<string, unknown>>) {
      alerts.push({
        title: `Low Spare Stock: ${s.name}`,
        details: `Remaining ${s.quantity} ${s.unit} (Min: ${s.min_stock} ${s.unit})`,
        severity: 'warning',
        href: '/spares',
        action: 'Reorder',
      });
    }
    for (const c of (expComplianceRes.results || []) as Array<Record<string, unknown>>) {
      alerts.push({
        title: `Document / Agreement Expiring: ${c.title}`,
        details: `Expires ${c.expiry_date} (Renewal: ${c.renewal_status}) — Renew or update now`,
        severity: 'critical',
        href: '/settings/business',
        action: 'Renew',
      });
    }
    if (bizExpRow) {
      const cutoff = new Date(Date.now() + 45 * 86400000).toISOString().slice(0, 10);
      const checks: Array<[string, unknown]> = [
        ['Crusher License', bizExpRow.crusher_license_expiry],
        ['Pollution CTO', bizExpRow.pollution_cto_expiry],
        ['Mining Lease Agreement', bizExpRow.mining_lease_expiry],
      ];
      for (const [label, dt] of checks) {
        const dStr = String(dt || '').trim();
        if (dStr && dStr <= cutoff) {
          alerts.push({
            title: `${label} Expiring / Due for Renewal`,
            details: `Expiry date: ${dStr}. Please renew or upload updated document.`,
            severity: 'critical',
            href: '/settings/business',
            action: 'Update',
          });
        }
      }
    }
    if ((pendAppRow?.c ?? 0) > 0) {
      alerts.push({
        title: `${pendAppRow?.c} Pending Approval Request(s)`,
        details: 'Business/document or operational updates awaiting Super Admin review.',
        severity: 'warning',
        href: '/analytics/approvals',
        action: 'Review',
      });
    }

    return json({
      success: true,
      counts: {
        total: alerts.length,
        critical: alerts.filter((a) => a.severity === 'critical').length,
        warning: alerts.filter((a) => a.severity === 'warning').length,
        info: alerts.filter((a) => a.severity === 'info').length,
      },
      alerts,
      data: notifsRes.results || [],
    });
  }

  return null;
}
