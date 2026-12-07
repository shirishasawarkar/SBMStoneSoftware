export async function handleHrQuarryRoyaltyRoutes(
  path: string,
  url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response
): Promise<Response | null> {
  // HR Employees
  if (path === '/api/hr/employees.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM employees WHERE company_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const name = String(b.name || b.full_name || '').trim();
      if (!name) return json({ success: false, error: 'Employee name is required.' }, 422);
      const res = await db
        .prepare('INSERT INTO employees (company_id, name, phone, role, daily_wage_paise) VALUES (?, ?, ?, ?, ?)')
        .bind(companyId, name, b.phone || null, b.role || b.designation || 'OPERATOR', Number(b.daily_wage_paise || 60000))
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id, name } }, 201);
    }
  }

  // HR Attendance
  if (path === '/api/hr/attendance.php') {
    if (request.method === 'GET') {
      const d = url.searchParams.get('date') || new Date().toISOString().slice(0, 10);
      const rows = await db
        .prepare(
          `SELECT a.*, e.name AS employee_name
           FROM attendance a
           JOIN employees e ON e.id = a.employee_id
           WHERE a.company_id = ? AND a.attendance_date = ?`
        )
        .bind(companyId, d)
        .all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO attendance (company_id, employee_id, attendance_date, status) VALUES (?, ?, ?, ?)')
        .bind(companyId, Number(b.employee_id), b.attendance_date || new Date().toISOString().slice(0, 10), b.status || 'PRESENT')
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // HR Advances
  if (path === '/api/hr/advances.php') {
    if (request.method === 'GET') {
      const rows = await db
        .prepare(
          `SELECT ha.*, e.name AS employee_name
           FROM hr_advances ha
           JOIN employees e ON e.id = ha.employee_id
           WHERE ha.company_id = ? ORDER BY ha.id DESC LIMIT 100`
        )
        .bind(companyId)
        .all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO hr_advances (company_id, employee_id, advance_date, amount_paise, remarks) VALUES (?, ?, ?, ?, ?)')
        .bind(companyId, Number(b.employee_id), b.advance_date || new Date().toISOString().slice(0, 10), Number(b.amount_paise || 0), b.remarks || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // HR Payroll
  if (path === '/api/hr/payroll.php') {
    if (request.method === 'GET') {
      const month = url.searchParams.get('month') || new Date().toISOString().slice(0, 7);
      const rows = await db
        .prepare(
          `SELECT p.*, e.name AS employee_name
           FROM payroll p
           JOIN employees e ON e.id = p.employee_id
           WHERE p.company_id = ? AND p.month = ? ORDER BY p.id DESC`
        )
        .bind(companyId, month)
        .all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO payroll (company_id, employee_id, month, days_worked, gross_paise, advance_deduction_paise, net_paise, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, Number(b.employee_id), b.month || new Date().toISOString().slice(0, 7), Number(b.days_worked || 0), Number(b.gross_paise || 0), Number(b.advance_deduction_paise || 0), Number(b.net_paise || 0), b.status || 'DRAFT')
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Quarry Blasting
  if (path === '/api/quarry/blasting.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM quarry_blasting WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO quarry_blasting (company_id, blast_date, holes_count, explosive_kg, estimated_mt, remarks) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.blast_date || new Date().toISOString().slice(0, 10), Number(b.holes_count || 0), Number(b.explosive_kg || 0), Number(b.estimated_mt || 0), b.remarks || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
    if (request.method === 'DELETE') {
      const id = Number(url.searchParams.get('id') || 0);
      if (id) await db.prepare('DELETE FROM quarry_blasting WHERE id = ? AND company_id = ?').bind(id, companyId).run();
      return json({ success: true });
    }
  }

  // Royalty Permits & Passes
  if (path === '/api/royalty/permits.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM royalty_permits WHERE company_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO royalty_permits (company_id, permit_number, material_id, total_mt, valid_until) VALUES (?, ?, ?, ?, ?)')
        .bind(companyId, String(b.permit_number || ''), b.material_id ? Number(b.material_id) : null, Number(b.total_mt || 0), b.valid_until || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  if (path === '/api/royalty/passes.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM royalty_passes WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO royalty_passes (company_id, permit_id, pass_number, vehicle_number, quantity_mt) VALUES (?, ?, ?, ?, ?)')
        .bind(companyId, Number(b.permit_id), String(b.pass_number || `RP-${Date.now().toString().slice(-6)}`), b.vehicle_number || null, Number(b.quantity_mt || 0))
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  return null;
}
