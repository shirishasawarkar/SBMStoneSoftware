export async function handleRemainingRoutes(
  path: string,
  _url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response
): Promise<Response | null> {
  // Fuel Logs
  if (path === '/api/machinery/fuel.php' || path === '/api/diesel/index.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM fuel_logs WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO fuel_logs (company_id, log_date, vehicle_id, machine_id, liters, cost_paise, remarks) VALUES (?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.log_date || new Date().toISOString().slice(0, 10), b.vehicle_id ? Number(b.vehicle_id) : null, b.machine_id ? Number(b.machine_id) : null, Number(b.liters || 0), Number(b.cost_paise || 0), b.remarks || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Maintenance Logs
  if (path === '/api/machinery/maintenance.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM maintenance_logs WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO maintenance_logs (company_id, log_date, machine_id, description, cost_paise, status) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.log_date || new Date().toISOString().slice(0, 10), b.machine_id ? Number(b.machine_id) : null, String(b.description || ''), Number(b.cost_paise || 0), b.status || 'COMPLETED')
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Spares
  if (path === '/api/spares/index.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM spares WHERE company_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO spares (company_id, code, name, quantity, unit, min_stock) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.code || null, String(b.name || ''), Number(b.quantity || 0), b.unit || 'PCS', Number(b.min_stock || 0))
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Compliance Documents
  if (path === '/api/compliance/documents.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM compliance_documents WHERE company_id = ? ORDER BY id DESC').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO compliance_documents (company_id, title, category, expiry_date, renewal_status) VALUES (?, ?, ?, ?, ?)')
        .bind(companyId, String(b.title || ''), b.category || 'LICENSE', b.expiry_date || null, b.renewal_status || 'NONE')
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  // Reports & Settings
  if (path.startsWith('/api/reports/') && request.method === 'GET') {
    return json({ success: true, data: [] });
  }
  if (path.startsWith('/api/settings/') && request.method === 'GET') {
    const companies = await db.prepare('SELECT * FROM companies WHERE id = ? AND is_active = 1').bind(companyId).all();
    return json({ success: true, data: companies.results || [] });
  }

  return null;
}
