import { parseRequestBody, parseRequestBodyWithFiles } from '../lib/requestBody';

export async function handleMastersRoutes(
  path: string,
  url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response,
  isOwnerOrSuperAdmin = true
): Promise<Response | null> {
  // Customers
  if (path === '/api/masters/customers.php') {
    if (request.method === 'GET') {
      const id = Number(url.searchParams.get('id') || 0);
      if (id > 0) {
        const c = await db
          .prepare('SELECT * FROM customers WHERE id = ? AND company_id = ? AND is_active = 1 LIMIT 1')
          .bind(id, companyId)
          .first<Record<string, unknown>>();
        if (!c) return json({ success: false, error: 'Customer not found.' }, 404);
        const sitesRes = await db
          .prepare('SELECT * FROM customer_sites WHERE company_id = ? AND customer_id = ? AND is_active = 1 ORDER BY id ASC')
          .bind(companyId, id)
          .all();
        return json({
          success: true,
          customer: {
            ...c,
            customer_name: c.name,
            mobile: c.phone || '',
            whatsapp_number: c.phone || '',
            whatsapp_opt_in: 1,
            billing_address: c.address || '',
            credit_limit: Number(c.credit_limit_paise || 0) / 100,
            payment_terms: '15 Days',
            delivery_sites: sitesRes.results || [],
          },
        });
      }

      const q = (url.searchParams.get('q') || '').trim().toLowerCase();
      const rows = q
        ? await db
            .prepare(
              `SELECT c.*, (SELECT COUNT(*) FROM customer_sites cs WHERE cs.customer_id = c.id AND cs.is_active = 1) AS sites_count
               FROM customers c
               WHERE c.company_id = ? AND c.is_active = 1 AND (lower(c.name) LIKE ? OR c.phone LIKE ? OR lower(COALESCE(c.code, '')) LIKE ?)
               ORDER BY c.id DESC`
            )
            .bind(companyId, `%${q}%`, `%${q}%`, `%${q}%`)
            .all()
        : await db
            .prepare(
              `SELECT c.*, (SELECT COUNT(*) FROM customer_sites cs WHERE cs.customer_id = c.id AND cs.is_active = 1) AS sites_count
               FROM customers c
               WHERE c.company_id = ? AND c.is_active = 1
               ORDER BY c.id DESC`
            )
            .bind(companyId)
            .all();

      const customers = ((rows.results || []) as Array<Record<string, unknown>>).map((c) => ({
        ...c,
        customer_name: c.name,
        mobile: c.phone || '',
        whatsapp_number: c.phone || '',
        whatsapp_opt_in: 1,
        billing_address: c.address || '',
        credit_limit: Number(c.credit_limit_paise || 0) / 100,
        payment_terms: '15 Days',
        sites_count: Number(c.sites_count || 0),
      }));
      return json({ success: true, data: customers, customers });
    }

    if (request.method === 'POST' || request.method === 'PUT') {
      const parsed = await parseRequestBodyWithFiles(request);
      if (parsed.fileError) return json({ success: false, error: parsed.fileError }, 422);
      const b = parsed.fields;
      const isPut = request.method === 'PUT' || String(b._method || '').toUpperCase() === 'PUT';
      const id = Number(b.id || 0);
      const name = String(b.customer_name || b.name || '').trim();
      const phone = String(b.mobile || b.phone || '').trim() || null;
      const email = String(b.email || '').trim() || null;
      const gstin = String(b.gstin || '').trim().toUpperCase() || null;
      const address = String(b.billing_address || b.address || '').trim() || null;
      const creditLimitPaise =
        b.credit_limit_paise !== undefined
          ? Number(b.credit_limit_paise || 0)
          : Math.round(Number(b.credit_limit || 0) * 100);
      const uploadedPhoto = parsed.files.photo?.dataUri || null;
      const removePhoto = String(b.remove_photo || '') === '1';

      if (isPut && !isOwnerOrSuperAdmin) {
        return json({ success: false, error: { code: 'ANTI_FRAUD_LOCK', message: 'Only Plant Owner or Super Admin can edit entered customer records.' } }, 403);
      }
      if (!name) return json({ success: false, error: 'Customer name is required.' }, 422);

      let customerId = id;
      if (isPut && id > 0) {
        const existing = await db.prepare('SELECT photo_path FROM customers WHERE id = ? AND company_id = ?').bind(id, companyId).first<{ photo_path: string | null }>();
        const finalPhoto = removePhoto ? null : (uploadedPhoto ?? existing?.photo_path ?? null);
        await db
          .prepare('UPDATE customers SET name = ?, phone = ?, email = ?, gstin = ?, address = ?, credit_limit_paise = ?, photo_path = ? WHERE id = ? AND company_id = ?')
          .bind(name, phone, email, gstin, address, creditLimitPaise, finalPhoto, id, companyId)
          .run();
      } else {
        const res = await db
          .prepare('INSERT INTO customers (company_id, code, name, phone, email, gstin, address, credit_limit_paise, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
          .bind(companyId, b.code || null, name, phone, email, gstin, address, creditLimitPaise, uploadedPhoto)
          .run();
        customerId = Number(res.meta.last_row_id);
      }

      if (b.delivery_sites) {
        let sites: Array<Record<string, unknown>> = [];
        try {
          sites = typeof b.delivery_sites === 'string' ? JSON.parse(b.delivery_sites) : (b.delivery_sites as Array<Record<string, unknown>>);
        } catch {
          sites = [];
        }
        if (Array.isArray(sites) && customerId > 0) {
          if (isPut) {
            await db.prepare('UPDATE customer_sites SET is_active = 0 WHERE customer_id = ? AND company_id = ?').bind(customerId, companyId).run();
          }
          for (const s of sites) {
            const sName = String(s.site_name || '').trim();
            if (!sName) continue;
            await db
              .prepare('INSERT INTO customer_sites (company_id, customer_id, site_name, address, distance_km) VALUES (?, ?, ?, ?, ?)')
              .bind(companyId, customerId, sName, String(s.address || '').trim() || null, Number(s.distance_km || 0))
              .run();
          }
        }
      }

      return json({ success: true, data: { id: customerId, name, customer_name: name } }, isPut ? 200 : 201);
    }

    if (request.method === 'DELETE') {
      const b = await parseRequestBody(request);
      const id = Number(url.searchParams.get('id') || b.id || 0);
      await db.prepare('UPDATE customers SET is_active = 0 WHERE id = ? AND company_id = ?').bind(id, companyId).run();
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
    const sites = rows.results || [];
    return json({ success: true, data: sites, sites });
  }

  // Suppliers
  if (path === '/api/masters/suppliers.php') {
    if (request.method === 'GET') {
      const id = Number(url.searchParams.get('id') || 0);
      if (id > 0) {
        const s = await db
          .prepare('SELECT * FROM suppliers WHERE id = ? AND company_id = ? AND is_active = 1 LIMIT 1')
          .bind(id, companyId)
          .first<Record<string, unknown>>();
        if (!s) return json({ success: false, error: 'Supplier not found.' }, 404);
        return json({
          success: true,
          supplier: {
            ...s,
            supplier_name: s.name,
            mobile: s.phone || '',
            opening_balance: 0,
            payment_terms: '15 Days',
          },
        });
      }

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
      const suppliers = ((rows.results || []) as Array<Record<string, unknown>>).map((s) => ({
        ...s,
        supplier_name: s.name,
        mobile: s.phone || '',
        opening_balance: 0,
        payment_terms: '15 Days',
      }));
      return json({ success: true, data: suppliers, suppliers });
    }

    if (request.method === 'POST' || request.method === 'PUT') {
      const parsed = await parseRequestBodyWithFiles(request);
      if (parsed.fileError) return json({ success: false, error: parsed.fileError }, 422);
      const b = parsed.fields;
      const isPut = request.method === 'PUT' || String(b._method || '').toUpperCase() === 'PUT';
      const id = Number(b.id || 0);
      const name = String(b.supplier_name || b.name || '').trim();
      const phone = String(b.mobile || b.phone || '').trim() || null;
      const category = String(b.category || 'RAW_MATERIAL').trim();
      const email = String(b.email || '').trim() || null;
      const gstin = String(b.gstin || '').trim().toUpperCase() || null;
      const address = String(b.address || '').trim() || null;
      const uploadedPhoto = parsed.files.photo?.dataUri || null;
      const removePhoto = String(b.remove_photo || '') === '1';

      if (isPut && !isOwnerOrSuperAdmin) {
        return json({ success: false, error: { code: 'ANTI_FRAUD_LOCK', message: 'Only Plant Owner or Super Admin can edit entered supplier records.' } }, 403);
      }
      if (!name) return json({ success: false, error: 'Supplier name is required.' }, 422);

      if (isPut && id > 0) {
        const existing = await db.prepare('SELECT photo_path FROM suppliers WHERE id = ? AND company_id = ?').bind(id, companyId).first<{ photo_path: string | null }>();
        const finalPhoto = removePhoto ? null : (uploadedPhoto ?? existing?.photo_path ?? null);
        await db
          .prepare('UPDATE suppliers SET name = ?, category = ?, phone = ?, email = ?, gstin = ?, address = ?, photo_path = ? WHERE id = ? AND company_id = ?')
          .bind(name, category, phone, email, gstin, address, finalPhoto, id, companyId)
          .run();
        return json({ success: true, data: { id, name, supplier_name: name } });
      }
      const res = await db
        .prepare('INSERT INTO suppliers (company_id, name, category, phone, email, gstin, address, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, name, category, phone, email, gstin, address, uploadedPhoto)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id, name, supplier_name: name } }, 201);
    }

    if (request.method === 'DELETE') {
      const b = await parseRequestBody(request);
      const id = Number(url.searchParams.get('id') || b.id || 0);
      await db.prepare('UPDATE suppliers SET is_active = 0 WHERE id = ? AND company_id = ?').bind(id, companyId).run();
      return json({ success: true });
    }
  }

  // Vehicles
  if (path === '/api/masters/vehicles.php') {
    if (request.method === 'GET') {
      const id = Number(url.searchParams.get('id') || 0);
      if (id > 0) {
        const v = await db
          .prepare('SELECT * FROM vehicles WHERE id = ? AND company_id = ? AND is_active = 1 LIMIT 1')
          .bind(id, companyId)
          .first<Record<string, unknown>>();
        if (!v) return json({ success: false, error: 'Vehicle not found.' }, 404);
        return json({
          success: true,
          vehicle: {
            ...v,
            registration_no: v.registration_number,
            tare_weight_mt: Number(v.tare_weight_kg || 0) / 1000,
            load_capacity_mt: Number(v.capacity_ton || 0),
            driver_mobile: v.driver_phone || '',
          },
        });
      }

      const q = (url.searchParams.get('q') || '').trim().toLowerCase();
      const own = (url.searchParams.get('ownership_type') || '').trim();
      let sql = 'SELECT * FROM vehicles WHERE company_id = ? AND is_active = 1';
      const params: unknown[] = [companyId];
      if (own && own !== 'ALL') {
        sql += ' AND upper(ownership_type) = ?';
        params.push(own.toUpperCase());
      }
      if (q) {
        sql += ' AND (lower(registration_number) LIKE ? OR lower(COALESCE(driver_name, \'\')) LIKE ?)';
        params.push(`%${q}%`, `%${q}%`);
      }
      sql += ' ORDER BY id DESC';
      const rows = await db.prepare(sql).bind(...params).all();
      const vehicles = ((rows.results || []) as Array<Record<string, unknown>>).map((v) => ({
        ...v,
        registration_no: v.registration_number,
        tare_weight_mt: Number(v.tare_weight_kg || 0) / 1000,
        load_capacity_mt: Number(v.capacity_ton || 0),
        driver_mobile: v.driver_phone || '',
      }));
      return json({ success: true, data: vehicles, vehicles });
    }

    if (request.method === 'POST' || request.method === 'PUT') {
      const parsed = await parseRequestBodyWithFiles(request);
      if (parsed.fileError) return json({ success: false, error: parsed.fileError }, 422);
      const b = parsed.fields;
      const isPut = request.method === 'PUT' || String(b._method || '').toUpperCase() === 'PUT';
      const id = Number(b.id || 0);
      const reg = String(b.registration_no || b.registration_number || '').trim().toUpperCase();
      if (isPut && !isOwnerOrSuperAdmin) {
        return json({ success: false, error: { code: 'ANTI_FRAUD_LOCK', message: 'Only Plant Owner or Super Admin can edit entered vehicle records.' } }, 403);
      }
      if (!reg) return json({ success: false, error: 'Registration number is required.' }, 422);

      const tareKg =
        b.tare_weight_kg !== undefined
          ? Number(b.tare_weight_kg || 0)
          : Math.round(Number(b.tare_weight_mt || 0) * 1000);
      const capTon = Number(b.load_capacity_mt ?? b.capacity_ton ?? 0);
      const driverPhone = String(b.driver_mobile || b.driver_phone || '').trim() || null;
      const vType = String(b.vehicle_type || 'TIPPER');
      const ownType = String(b.ownership_type || 'OWNED');
      const driverName = String(b.driver_name || '').trim() || null;
      const uploadedPhoto = parsed.files.photo?.dataUri || null;
      const removePhoto = String(b.remove_photo || '') === '1';

      if (isPut && id > 0) {
        const existing = await db.prepare('SELECT photo_path FROM vehicles WHERE id = ? AND company_id = ?').bind(id, companyId).first<{ photo_path: string | null }>();
        const finalPhoto = removePhoto ? null : (uploadedPhoto ?? existing?.photo_path ?? null);
        await db
          .prepare('UPDATE vehicles SET registration_number = ?, vehicle_type = ?, ownership_type = ?, tare_weight_kg = ?, capacity_ton = ?, driver_name = ?, driver_phone = ?, photo_path = ? WHERE id = ? AND company_id = ?')
          .bind(reg, vType, ownType, tareKg, capTon, driverName, driverPhone, finalPhoto, id, companyId)
          .run();
        return json({ success: true, data: { id, registration_number: reg, registration_no: reg } });
      }
      const res = await db
        .prepare('INSERT INTO vehicles (company_id, registration_number, vehicle_type, ownership_type, tare_weight_kg, capacity_ton, driver_name, driver_phone, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, reg, vType, ownType, tareKg, capTon, driverName, driverPhone, uploadedPhoto)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id, registration_number: reg, registration_no: reg } }, 201);
    }

    if (request.method === 'DELETE') {
      const b = await parseRequestBody(request);
      const id = Number(url.searchParams.get('id') || b.id || 0);
      await db.prepare('UPDATE vehicles SET is_active = 0 WHERE id = ? AND company_id = ?').bind(id, companyId).run();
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
      const materials = ((rows.results || []) as Array<Record<string, unknown>>).map((m) => ({
        ...m,
        material_name: m.name,
        primary_unit: m.unit,
        conversion_factor: 1,
        opening_stock: 0,
      }));
      return json({ success: true, data: materials, materials });
    }

    if (request.method === 'POST' || request.method === 'PUT') {
      const b = await parseRequestBody(request);
      const isPut = request.method === 'PUT' || String(b._method || '').toUpperCase() === 'PUT';
      const id = Number(b.id || 0);
      const name = String(b.material_name || b.name || '').trim();
      if (isPut && !isOwnerOrSuperAdmin) {
        return json({ success: false, error: { code: 'ANTI_FRAUD_LOCK', message: 'Only Plant Owner or Super Admin can edit entered material records.' } }, 403);
      }
      if (!name) return json({ success: false, error: 'Material name is required.' }, 422);
      const unit = String(b.primary_unit || b.unit || 'MT');
      const cat = String(b.category || 'FINISHED');
      const hsn = String(b.hsn_code || '').trim() || null;
      const gst = Number(b.gst_rate ?? 5);
      const baseRate = Number(b.base_rate_paise || 0);

      if (isPut && id > 0) {
        await db
          .prepare('UPDATE materials SET name = ?, category = ?, unit = ?, hsn_code = ?, gst_rate = ?, base_rate_paise = ? WHERE id = ? AND company_id = ?')
          .bind(name, cat, unit, hsn, gst, baseRate, id, companyId)
          .run();
        return json({ success: true, data: { id, name, material_name: name } });
      }
      const res = await db
        .prepare('INSERT INTO materials (company_id, code, name, category, unit, hsn_code, gst_rate, base_rate_paise) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.code || null, name, cat, unit, hsn, gst, baseRate)
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id, name, material_name: name } }, 201);
    }

    if (request.method === 'DELETE') {
      const b = await parseRequestBody(request);
      const id = Number(url.searchParams.get('id') || b.id || 0);
      await db.prepare('UPDATE materials SET is_active = 0 WHERE id = ? AND company_id = ?').bind(id, companyId).run();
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
      const rateCards = ((rows.results || []) as Array<Record<string, unknown>>).map((rc) => {
        const matRate = Number(rc.rate_paise || 0) / 100;
        const trnRate = Number(rc.freight_paise || 0) / 100;
        return {
          ...rc,
          billing_unit: 'MT',
          material_rate: matRate,
          transport_rate: trnRate,
          royalty_rate: 0,
          total_rate: matRate + trnRate,
        };
      });
      return json({ success: true, data: rateCards, rate_cards: rateCards });
    }

    if (request.method === 'POST') {
      const b = await parseRequestBody(request);
      const cid = Number(b.customer_id || 0);
      const sid = b.site_id ? Number(b.site_id) : null;
      if (!cid) return json({ success: false, error: 'Customer is required.' }, 422);

      if (Array.isArray(b.rates)) {
        for (const r of b.rates as Array<Record<string, unknown>>) {
          const matId = Number(r.material_id || 0);
          if (!matId) continue;
          const ratePaise = Math.round(Number(r.material_rate || 0) * 100);
          const freightPaise = Math.round(Number(r.transport_rate || 0) * 100);
          await db
            .prepare('UPDATE rate_cards SET is_active = 0 WHERE company_id = ? AND customer_id = ? AND material_id = ? AND (site_id IS ? OR site_id = ?)')
            .bind(companyId, cid, matId, sid, sid)
            .run();
          await db
            .prepare('INSERT INTO rate_cards (company_id, customer_id, site_id, material_id, rate_paise, freight_paise) VALUES (?, ?, ?, ?, ?, ?)')
            .bind(companyId, cid, sid, matId, ratePaise, freightPaise)
            .run();
        }
        return json({ success: true });
      }

      const res = await db
        .prepare('INSERT INTO rate_cards (company_id, customer_id, site_id, material_id, rate_paise, freight_paise) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, cid, sid, Number(b.material_id), Number(b.rate_paise || 0), Number(b.freight_paise || 0))
        .run();
      return json({ success: true, data: { id: res.meta.last_row_id } }, 201);
    }
  }

  return null;
}
