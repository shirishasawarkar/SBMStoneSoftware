import { parseRequestBody } from '../lib/requestBody';

export async function handleV1CompatRoutes(
  path: string,
  _url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response,
  isSuperAdmin = false
): Promise<Response | null> {
  // Users
  if (path === '/api/v1/users') {
    if (request.method === 'GET') {
      const rows = await db
        .prepare(
          `SELECT u.id, u.email, u.phone, u.full_name, u.is_super_admin, u.is_active,
                  ucr.role_code, ucr.role_name, ucr.all_plants, ucr.is_active AS membership_active
           FROM user_company_roles ucr
           JOIN users u ON u.id = ucr.user_id
           WHERE ucr.company_id = ?
           ORDER BY u.id ASC`
        )
        .bind(companyId)
        .all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = await parseRequestBody(request);
      const fullName = String(b.full_name || '').trim();
      const email = String(b.email || '').trim().toLowerCase();
      const phone = String(b.phone || '').trim() || null;
      const password = String(b.password || '');
      const roleId = Number(b.role_id || 0);
      if (!fullName || !email || password.length < 6) {
        return json({ success: false, error: { code: 'VALIDATION_ERROR', message: 'Full name, email, and password (min 6 chars) are required.' } }, 422);
      }
      const existing = await db.prepare('SELECT id FROM users WHERE lower(email) = ? LIMIT 1').bind(email).first();
      if (existing) {
        return json({ success: false, error: { code: 'DUPLICATE_USER', message: 'Email already exists.' } }, 409);
      }
      const roleRow = roleId
        ? await db.prepare('SELECT id, name, slug FROM roles WHERE id = ? AND company_id = ? LIMIT 1').bind(roleId, companyId).first<{ id: number; name: string; slug: string }>()
        : null;
      const uRes = await db
        .prepare('INSERT INTO users (email, phone, full_name, password_hash, is_super_admin, is_active) VALUES (?, ?, ?, ?, 0, 1)')
        .bind(email, phone, fullName, `plain:${password}`)
        .run();
      const userId = Number(uRes.meta.last_row_id);
      await db
        .prepare('INSERT INTO user_company_roles (user_id, company_id, role_code, role_name, all_plants, is_active) VALUES (?, ?, ?, ?, ?, 1)')
        .bind(userId, companyId, roleRow?.slug || 'PLANT_MANAGER', roleRow?.name || 'Plant Manager', b.all_plants ? 1 : 0)
        .run();
      return json({ success: true, data: { id: userId, email, full_name: fullName } }, 201);
    }
  }

  // Super Admin: Change Password for Any User / Role
  const pwdMatch = path.match(/^\/api\/v1\/users\/(\d+)\/password$/);
  if (pwdMatch && request.method === 'POST') {
    if (!isSuperAdmin) {
      return json({ success: false, error: { code: 'FORBIDDEN', message: 'Only Super Admin can change user passwords.' } }, 403);
    }
    const targetUserId = Number(pwdMatch[1]);
    const b = await parseRequestBody(request);
    const newPassword = String(b.password || '');
    if (newPassword.length < 6) {
      return json({ success: false, error: { code: 'VALIDATION_ERROR', message: 'Password must be at least 6 characters.' } }, 422);
    }
    const targetUser = await db.prepare('SELECT id, email FROM users WHERE id = ? LIMIT 1').bind(targetUserId).first<{ id: number; email: string }>();
    if (!targetUser) {
      return json({ success: false, error: { code: 'NOT_FOUND', message: 'User not found.' } }, 404);
    }
    await db.prepare('UPDATE users SET password_hash = ? WHERE id = ?').bind(`plain:${newPassword}`, targetUserId).run();
    await db
      .prepare("INSERT INTO audit_logs (company_id, user_name, role_name, module_name, action_type, summary) VALUES (?, 'Super Admin', 'Super Admin', 'settings', 'PASSWORD_CHANGE', ?)")
      .bind(companyId, `Password changed for user #${targetUserId} (${targetUser.email})`)
      .run()
      .catch(() => null);
    return json({ success: true, data: { id: targetUserId, updated: true } });
  }

  // Super Admin: Factory Reset All Business Data (preserves users, roles, permissions, company & settings)
  if (path === '/api/v1/admin/reset-data' && request.method === 'POST') {
    if (!isSuperAdmin) {
      return json({ success: false, error: { code: 'FORBIDDEN', message: 'Only Super Admin can reset application data.' } }, 403);
    }
    await db
      .prepare('DELETE FROM invoice_items WHERE invoice_id IN (SELECT id FROM invoices WHERE company_id = ?)')
      .bind(companyId)
      .run()
      .catch(() => null);
    const tablesToClear = [
      'invoices',
      'payments',
      'supplier_bills',
      'cashbook_entries',
      'quotations',
      'bookings',
      'weighbridge_dispatches',
      'weighbridge_inwards',
      'stockyard_balances',
      'production_shifts',
      'production_downtime',
      'quarry_blasting',
      'royalty_passes',
      'royalty_permits',
      'attendance',
      'hr_advances',
      'payroll',
      'employees',
      'fuel_logs',
      'diesel_purchases',
      'maintenance_logs',
      'spare_transactions',
      'spares',
      'freight_settlements',
      'overheads',
      'compliance_documents',
      'approval_requests',
      'notifications',
      'rate_cards',
      'customer_sites',
      'customers',
      'suppliers',
      'vehicles',
      'materials',
      'machines',
    ];
    let clearedCount = 0;
    for (const tbl of tablesToClear) {
      const res = await db
        .prepare(`DELETE FROM ${tbl} WHERE company_id = ?`)
        .bind(companyId)
        .run()
        .catch(() => null);
      if (res) clearedCount++;
    }
    await db.prepare("UPDATE companies SET onboarding_status = 'PENDING' WHERE id = ?").bind(companyId).run().catch(() => null);
    await db
      .prepare("INSERT INTO audit_logs (company_id, user_name, role_name, module_name, action_type, summary) VALUES (?, 'Super Admin', 'Super Admin', 'settings', 'SYSTEM_RESET', 'Factory reset executed: all business & master data cleared while preserving users, roles, and settings.')")
      .bind(companyId)
      .run()
      .catch(() => null);
    return json({ success: true, data: { cleared_tables: clearedCount, onboarding_status: 'PENDING' } });
  }

  // Roles
  if (path === '/api/v1/roles' && request.method === 'GET') {
    const rows = await db
      .prepare('SELECT id, name, slug AS code, description FROM roles WHERE company_id = ? ORDER BY id ASC')
      .bind(companyId)
      .all();
    return json({ success: true, data: rows.results || [] });
  }

  // Companies
  if (path === '/api/v1/companies') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM companies WHERE is_active = 1 ORDER BY id ASC').all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = await parseRequestBody(request);
      const legalName = String(b.legal_name || '').trim();
      const tradeName = String(b.trade_name || legalName).trim();
      const code = String(b.code || `SBM-${Date.now().toString().slice(-4)}`).trim();
      if (!legalName) return json({ success: false, error: 'Legal name is required.' }, 422);
      const res = await db
        .prepare("INSERT INTO companies (code, legal_name, trade_name, base_currency, tenant_status, is_active) VALUES (?, ?, ?, 'INR', 'ACTIVE', 1)")
        .bind(code, legalName, tradeName)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Plants
  if (path === '/api/v1/plants') {
    if (request.method === 'GET') {
      const biz = await db.prepare('SELECT company_id AS id, plant_name AS name, address FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>();
      return json({
        success: true,
        data: biz ? [{ id: 1, code: 'PLT-1', name: biz.name || 'Primary Crusher Plant', address: biz.address || '' }] : [],
      });
    }
    if (request.method === 'POST') {
      return json({ success: true, data: { id: 1 } }, 201);
    }
  }

  // Employees POST + Advances
  if (path === '/api/v1/employees' && request.method === 'POST') {
    const b = await parseRequestBody(request);
    const name = String(b.full_name || b.name || '').trim();
    if (!name) return json({ success: false, error: 'Employee name is required.' }, 422);
    const res = await db
      .prepare('INSERT INTO employees (company_id, name, phone, role, daily_wage_paise) VALUES (?, ?, ?, ?, ?)')
      .bind(companyId, name, b.phone || null, b.role || b.designation || 'OPERATOR', Number(b.daily_wage_paise || 60000))
      .run();
    return json({ success: true, data: { id: res.meta.last_row_id, name } }, 201);
  }
  const empAdvMatch = path.match(/^\/api\/v1\/employees\/(\d+)\/advances$/);
  if (empAdvMatch && request.method === 'POST') {
    const b = await parseRequestBody(request);
    const res = await db
      .prepare('INSERT INTO hr_advances (company_id, employee_id, advance_date, amount_paise, remarks) VALUES (?, ?, ?, ?, ?)')
      .bind(companyId, Number(empAdvMatch[1]), b.advance_date || new Date().toISOString().slice(0, 10), Number(b.amount_paise || 0), b.remarks || null)
      .run();
    return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
  }

  // Attendance bulk
  if (path === '/api/v1/attendance/bulk' && request.method === 'POST') {
    const b = await parseRequestBody(request);
    const items = Array.isArray(b.records) ? b.records : [];
    for (const r of items as Array<Record<string, unknown>>) {
      await db
        .prepare('INSERT INTO attendance (company_id, employee_id, attendance_date, status) VALUES (?, ?, ?, ?)')
        .bind(companyId, Number(r.employee_id), r.attendance_date || new Date().toISOString().slice(0, 10), r.status || 'PRESENT')
        .run();
    }
    return json({ success: true, count: items.length });
  }

  // Payroll run / approve / pay
  if (path === '/api/v1/payroll/run' && request.method === 'POST') {
    const b = await parseRequestBody(request);
    const month = String(b.month || new Date().toISOString().slice(0, 7));
    const emps = await db.prepare('SELECT id, daily_wage_paise FROM employees WHERE company_id = ? AND is_active = 1').bind(companyId).all();
    let created = 0;
    for (const e of (emps.results || []) as Array<Record<string, unknown>>) {
      await db
        .prepare("INSERT INTO payroll (company_id, employee_id, month, days_worked, gross_paise, net_paise, status) VALUES (?, ?, ?, 26, ?, ?, 'DRAFT')")
        .bind(companyId, e.id, month, Number(e.daily_wage_paise || 0) * 26, Number(e.daily_wage_paise || 0) * 26)
        .run();
      created++;
    }
    return json({ success: true, data: { created } }, 201);
  }
  const payAppMatch = path.match(/^\/api\/v1\/payroll\/(\d+)\/(approve|pay)$/);
  if (payAppMatch && request.method === 'POST') {
    const status = payAppMatch[2] === 'approve' ? 'APPROVED' : 'PAID';
    await db.prepare('UPDATE payroll SET status = ? WHERE id = ? AND company_id = ?').bind(status, Number(payAppMatch[1]), companyId).run();
    return json({ success: true, data: { status } });
  }

  // Machinery POST & meter
  if (path === '/api/v1/machinery' && request.method === 'POST') {
    const b = await parseRequestBody(request);
    const name = String(b.name || b.machine_name || '').trim();
    if (!name) return json({ success: false, error: 'Machine name is required.' }, 422);
    const code = String(b.code || `MCH-${Date.now().toString().slice(-4)}`).trim();
    const res = await db
      .prepare('INSERT INTO machines (company_id, code, name, machine_type, is_active) VALUES (?, ?, ?, ?, 1)')
      .bind(companyId, code, name, String(b.machine_type || 'CRUSHER'))
      .run();
    return json({ success: true, data: { id: res.meta.last_row_id, code, name } }, 201);
  }
  if (/^\/api\/v1\/machinery\/\d+\/meter$/.test(path) && (request.method === 'POST' || request.method === 'PATCH')) {
    return json({ success: true });
  }

  // Fuel & Maintenance POST
  if (path === '/api/v1/fleet/fuel-logs' && request.method === 'POST') {
    const b = await parseRequestBody(request);
    const res = await db
      .prepare('INSERT INTO fuel_logs (company_id, log_date, vehicle_id, machine_id, liters, cost_paise, remarks) VALUES (?, ?, ?, ?, ?, ?, ?)')
      .bind(companyId, b.log_date || new Date().toISOString().slice(0, 10), b.vehicle_id ? Number(b.vehicle_id) : null, b.machine_id ? Number(b.machine_id) : null, Number(b.liters || 0), Number(b.cost_paise || 0), b.remarks || null)
      .run();
    return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
  }
  if (path === '/api/v1/maintenance/records' && request.method === 'POST') {
    const b = await parseRequestBody(request);
    const res = await db
      .prepare('INSERT INTO maintenance_logs (company_id, log_date, machine_id, description, cost_paise, status) VALUES (?, ?, ?, ?, ?, ?)')
      .bind(companyId, b.log_date || new Date().toISOString().slice(0, 10), b.machine_id ? Number(b.machine_id) : null, String(b.description || ''), Number(b.cost_paise || 0), 'COMPLETED')
      .run();
    return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
  }
  if (path === '/api/v1/maintenance/schedules' && request.method === 'POST') {
    return json({ success: true, data: { id: 1 } }, 201);
  }

  // Compliance Documents POST & renewal-status
  if (path === '/api/v1/compliance-documents' && request.method === 'POST') {
    const b = await parseRequestBody(request);
    const res = await db
      .prepare('INSERT INTO compliance_documents (company_id, title, category, expiry_date, renewal_status) VALUES (?, ?, ?, ?, ?)')
      .bind(companyId, String(b.title || ''), b.category || 'LICENSE', b.expiry_date || null, b.renewal_status || 'NONE')
      .run();
    return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
  }
  const compRenMatch = path.match(/^\/api\/v1\/compliance-documents\/(\d+)\/renewal-status$/);
  if (compRenMatch && (request.method === 'POST' || request.method === 'PATCH')) {
    const b = await parseRequestBody(request);
    await db
      .prepare('UPDATE compliance_documents SET renewal_status = ? WHERE id = ? AND company_id = ?')
      .bind(String(b.renewal_status || 'APPLIED'), Number(compRenMatch[1]), companyId)
      .run();
    return json({ success: true });
  }

  // Admin tenant status
  const tenMatch = path.match(/^\/api\/v1\/admin\/tenants\/(\d+)\/status$/);
  if (tenMatch && (request.method === 'POST' || request.method === 'PATCH')) {
    const b = await parseRequestBody(request);
    await db.prepare('UPDATE companies SET tenant_status = ? WHERE id = ?').bind(String(b.tenant_status || 'ACTIVE'), Number(tenMatch[1])).run();
    return json({ success: true });
  }

  // Notification settings
  if (path === '/api/v1/notifications/settings') {
    return json({ success: true, data: { whatsapp_enabled: true, email_enabled: true, sms_enabled: false } });
  }

  // Dispatches v1
  if (path === '/api/v1/dispatches') {
    if (request.method === 'GET') {
      const rows = await db
        .prepare('SELECT * FROM weighbridge_dispatches WHERE company_id = ? ORDER BY id DESC LIMIT 100')
        .bind(companyId)
        .all();
      return json({ success: true, data: rows.results || [] });
    }
  }
  const dispMatch = path.match(/^\/api\/v1\/dispatches\/(\d+)\/deliver$/);
  if (dispMatch && request.method === 'POST') {
    await db.prepare("UPDATE weighbridge_dispatches SET status = 'COMPLETED' WHERE id = ? AND company_id = ?").bind(Number(dispMatch[1]), companyId).run();
    return json({ success: true });
  }

  // Quotations / Invoices / Stock-adjustments actions
  const quoteStatMatch = path.match(/^\/api\/v1\/quotations\/(\d+)\/status$/);
  if (quoteStatMatch && request.method === 'POST') {
    const b = await parseRequestBody(request);
    await db.prepare('UPDATE quotations SET status = ? WHERE id = ? AND company_id = ?').bind(String(b.status || 'ACCEPTED'), Number(quoteStatMatch[1]), companyId).run();
    return json({ success: true });
  }
  const quoteConvMatch = path.match(/^\/api\/v1\/quotations\/(\d+)\/convert-booking$/);
  if (quoteConvMatch && request.method === 'POST') {
    const q = await db.prepare('SELECT * FROM quotations WHERE id = ? AND company_id = ?').bind(Number(quoteConvMatch[1]), companyId).first<Record<string, unknown>>();
    if (!q) return json({ success: false, error: 'Quotation not found.' }, 404);
    const res = await db
      .prepare("INSERT INTO bookings (company_id, booking_number, customer_id, material_id, booked_mt, status) VALUES (?, ?, ?, 1, 100, 'OPEN')")
      .bind(companyId, `BK-${Date.now().toString().slice(-6)}`, q.customer_id)
      .run();
    return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
  }
  const invFinMatch = path.match(/^\/api\/v1\/invoices\/(\d+)\/finalize$/);
  if (invFinMatch && request.method === 'POST') {
    await db.prepare("UPDATE invoices SET status = 'FINALIZED' WHERE id = ? AND company_id = ?").bind(Number(invFinMatch[1]), companyId).run();
    return json({ success: true });
  }
  if (/^\/api\/v1\/stock-adjustments\/\d+\/approve$/.test(path) && request.method === 'POST') {
    return json({ success: true });
  }

  return null;
}
