export async function handleMastersRoutes(
  path: string,
  url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response
): Promise<Response | null> {
  // Customers
  if (path === '/api/masters/customers.php') {
    if (request.method === 'GET') {
      const q = (url.searchParams.get('q') || '').trim().toLowerCase();
      const rows = q
        ? await db
            .prepare('SELECT * FROM customers WHERE company_id = ? AND is_active = 1 AND (lower(name) LIKE ? OR phone LIKE ? OR lower(code) LIKE ?) ORDER BY id DESC')
            .bind(companyId, `%${q}%`, `%${q}%`, `%${q}%`)
            .all()
        : await db
            .prepare('SELECT * FROM customers WHERE company_id = ? AND is_active = 1 ORDER BY id DESC')
            .bind(companyId)
            .all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const name = String(b.name || '').trim();
      if (!name) return json({ success: false, error: 'Customer name is required.' }, 422);
      const res = await db
        .prepare('INSERT INTO customers (company_id, code, name, phone, email, gstin, address) VALUES (?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.code || null, name, b.phone || null, b.email || null, b.gstin || null, b.address || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id, name } }, 201);
    }
    if (request.method === 'DELETE') {
      const b = (await request.json()) as Record<string, unknown>;
      await db.prepare('UPDATE customers SET is_active = 0 WHERE id = ? AND company_id = ?').bind(b.id, companyId).run();
      return json({ success: true });
    }
  }

  // Customer Sites
  if (path === '/api/masters/customer-sites.php' && request.method === 'GET') {
    const cid = Number(url.searchParams.get('customer_id') || 0);
    const rows = await db
      .prepare('SELECT * FROM customer_sites WHERE company_id = ? AND customer_id = ? AND is_active = 1 ORDER BY id DESC')
      .bind(companyId, cid)
      .all();
    return json({ success: true, data: rows.results || [] });
  }

  // Suppliers
  if (path === '/api/masters/suppliers.php') {
    if (request.method === 'GET') {
      const q = (url.searchParams.get('q') || '').trim().toLowerCase();
      const cat = (url.searchParams.get('category') || '').trim();
      let sql = 'SELECT * FROM suppliers WHERE company_id = ? AND is_active = 1';
      const params: unknown[] = [companyId];
      if (cat && cat !== 'ALL') {
        sql += ' AND category = ?';
        params.push(cat);
      }
      if (q) {
        sql += ' AND (lower(name) LIKE ? OR phone LIKE ?)';
        params.push(`%${q}%`, `%${q}%`);
      }
      sql += ' ORDER BY id DESC';
      const rows = await db.prepare(sql).bind(...params).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const name = String(b.name || '').trim();
      if (!name) return json({ success: false, error: 'Supplier name is required.' }, 422);
      const res = await db
        .prepare('INSERT INTO suppliers (company_id, name, category, phone, email, gstin, address) VALUES (?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, name, b.category || 'RAW_MATERIAL', b.phone || null, b.email || null, b.gstin || null, b.address || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id, name } }, 201);
    }
    if (request.method === 'DELETE') {
      const b = (await request.json()) as Record<string, unknown>;
      await db.prepare('UPDATE suppliers SET is_active = 0 WHERE id = ? AND company_id = ?').bind(b.id, companyId).run();
      return json({ success: true });
    }
  }

  // Vehicles
  if (path === '/api/masters/vehicles.php') {
    if (request.method === 'GET') {
      const q = (url.searchParams.get('q') || '').trim().toLowerCase();
      const own = (url.searchParams.get('ownership_type') || '').trim();
      let sql = 'SELECT * FROM vehicles WHERE company_id = ? AND is_active = 1';
      const params: unknown[] = [companyId];
      if (own && own !== 'ALL') {
        sql += ' AND ownership_type = ?';
        params.push(own);
      }
      if (q) {
        sql += ' AND (lower(registration_number) LIKE ? OR lower(driver_name) LIKE ?)';
        params.push(`%${q}%`, `%${q}%`);
      }
      sql += ' ORDER BY id DESC';
      const rows = await db.prepare(sql).bind(...params).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const reg = String(b.registration_number || '').trim().toUpperCase();
      if (!reg) return json({ success: false, error: 'Registration number is required.' }, 422);
      const res = await db
        .prepare('INSERT INTO vehicles (company_id, registration_number, vehicle_type, ownership_type, tare_weight_kg, capacity_ton, driver_name, driver_phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, reg, b.vehicle_type || 'TIPPER', b.ownership_type || 'OWNED', Number(b.tare_weight_kg || 0), Number(b.capacity_ton || 0), b.driver_name || null, b.driver_phone || null)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id, registration_number: reg } }, 201);
    }
    if (request.method === 'DELETE') {
      const b = (await request.json()) as Record<string, unknown>;
      await db.prepare('UPDATE vehicles SET is_active = 0 WHERE id = ? AND company_id = ?').bind(b.id, companyId).run();
      return json({ success: true });
    }
  }

  // Materials
  if (path === '/api/masters/materials.php') {
    if (request.method === 'GET') {
      const cat = (url.searchParams.get('category') || '').trim();
      const rows = cat
        ? await db.prepare('SELECT * FROM materials WHERE company_id = ? AND is_active = 1 AND category = ? ORDER BY id DESC').bind(companyId, cat).all()
        : await db.prepare('SELECT * FROM materials WHERE company_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const name = String(b.name || '').trim();
      if (!name) return json({ success: false, error: 'Material name is required.' }, 422);
      const res = await db
        .prepare('INSERT INTO materials (company_id, code, name, category, unit, hsn_code, gst_rate, base_rate_paise) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.code || null, name, b.category || 'FINISHED', b.unit || 'MT', b.hsn_code || null, Number(b.gst_rate || 5), Number(b.base_rate_paise || 0))
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id, name } }, 201);
    }
    if (request.method === 'DELETE') {
      const b = (await request.json()) as Record<string, unknown>;
      await db.prepare('UPDATE materials SET is_active = 0 WHERE id = ? AND company_id = ?').bind(b.id, companyId).run();
      return json({ success: true });
    }
  }

  // Rate Cards
  if (path === '/api/masters/rate-cards.php') {
    if (request.method === 'GET') {
      const cid = Number(url.searchParams.get('customer_id') || 0);
      const rows = cid
        ? await db.prepare('SELECT * FROM rate_cards WHERE company_id = ? AND customer_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId, cid).all()
        : await db.prepare('SELECT * FROM rate_cards WHERE company_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId).all();
      return json({ success: true, data: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO rate_cards (company_id, customer_id, site_id, material_id, rate_paise, freight_paise) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, Number(b.customer_id), b.site_id ? Number(b.site_id) : null, Number(b.material_id), Number(b.rate_paise || 0), Number(b.freight_paise || 0))
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  return null;
}
