export async function handleInventoryProductionRoutes(
  path: string,
  url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response
): Promise<Response | null> {
  // Stockyard
  if (path === '/api/inventory/stockyard.php') {
    if (request.method === 'GET') {
      const matId = Number(url.searchParams.get('material_id') || 0);
      const rows = matId
        ? await db
            .prepare(
              `SELECT sb.*, m.name AS material_name, m.code AS material_code, m.unit
               FROM stockyard_balances sb
               JOIN materials m ON m.id = sb.material_id
               WHERE sb.company_id = ? AND sb.material_id = ?`
            )
            .bind(companyId, matId)
            .all()
        : await db
            .prepare(
              `SELECT sb.*, m.name AS material_name, m.code AS material_code, m.unit
               FROM stockyard_balances sb
               JOIN materials m ON m.id = sb.material_id
               WHERE sb.company_id = ? ORDER BY sb.material_id ASC`
            )
            .bind(companyId)
            .all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const matId = Number(b.material_id || 0);
      const qty = Number(b.quantity_mt || 0);
      if (!matId) return json({ success: false, error: 'material_id is required.' }, 422);
      await db
        .prepare("UPDATE stockyard_balances SET quantity_mt = ?, updated_at = datetime('now') WHERE company_id = ? AND material_id = ?")
        .bind(qty, companyId, matId)
        .run();
      return json({ success: true });
    }
  }

  // Machines
  if (path === '/api/masters/machines.php') {
    if (request.method === 'GET') {
      const rows = await db
        .prepare('SELECT * FROM machines WHERE company_id = ? AND is_active = 1 ORDER BY id ASC')
        .bind(companyId)
        .all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const name = String(b.name || b.machine_name || '').trim();
      if (!name) return json({ success: false, error: 'Machine name is required.' }, 422);
      const code = String(b.code || `MCH-${Date.now().toString().slice(-4)}`).trim();
      const res = await db
        .prepare('INSERT INTO machines (company_id, code, name, machine_type, is_active) VALUES (?, ?, ?, ?, 1)')
        .bind(companyId, code, name, String(b.machine_type || 'CRUSHER'))
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id, code, name } }, 201);
    }
    if (request.method === 'DELETE') {
      const b = (await request.json().catch(() => ({}))) as Record<string, unknown>;
      const id = Number(url.searchParams.get('id') || b.id || 0);
      await db.prepare('UPDATE machines SET is_active = 0 WHERE id = ? AND company_id = ?').bind(id, companyId).run();
      return json({ success: true });
    }
  }

  // Yield presets
  if (path === '/api/production/yield-presets.php' && request.method === 'GET') {
    return json({ success: true, data: [] });
  }

  // Production Shifts
  if (path === '/api/production/shifts.php') {
    if (request.method === 'GET') {
      const rows = await db
        .prepare(
          `SELECT ps.*, m.name AS machine_name
           FROM production_shifts ps
           LEFT JOIN machines m ON m.id = ps.machine_id
           WHERE ps.company_id = ? ORDER BY ps.id DESC LIMIT 100`
        )
        .bind(companyId)
        .all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare(
          'INSERT INTO production_shifts (company_id, shift_date, shift_name, machine_id, input_mt, output_mt, status, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )
        .bind(
          companyId,
          b.shift_date || new Date().toISOString().slice(0, 10),
          b.shift_name || 'DAY',
          b.machine_id ? Number(b.machine_id) : null,
          Number(b.input_mt || 0),
          Number(b.output_mt || 0),
          b.status || 'COMPLETED',
          b.remarks || null
        )
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
    if (request.method === 'DELETE') {
      const id = Number(url.searchParams.get('id') || 0);
      if (id) {
        await db.prepare('DELETE FROM production_shifts WHERE id = ? AND company_id = ?').bind(id, companyId).run();
      }
      return json({ success: true });
    }
  }

  // Production Downtime
  if (path === '/api/production/downtime.php') {
    if (request.method === 'GET') {
      const rows = await db
        .prepare(
          `SELECT pd.*, m.name AS machine_name
           FROM production_downtime pd
           LEFT JOIN machines m ON m.id = pd.machine_id
           WHERE pd.company_id = ? ORDER BY pd.id DESC LIMIT 100`
        )
        .bind(companyId)
        .all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare(
          'INSERT INTO production_downtime (company_id, downtime_date, machine_id, category, duration_minutes, remarks) VALUES (?, ?, ?, ?, ?, ?)'
        )
        .bind(
          companyId,
          b.downtime_date || new Date().toISOString().slice(0, 10),
          b.machine_id ? Number(b.machine_id) : null,
          b.category || 'MECHANICAL',
          Number(b.duration_minutes || 0),
          b.remarks || null
        )
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
    if (request.method === 'DELETE') {
      const id = Number(url.searchParams.get('id') || 0);
      if (id) {
        await db.prepare('DELETE FROM production_downtime WHERE id = ? AND company_id = ?').bind(id, companyId).run();
      }
      return json({ success: true });
    }
  }

  return null;
}
