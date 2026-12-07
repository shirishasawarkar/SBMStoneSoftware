export async function handleOperationsRoutes(
  path: string,
  url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response,
  isOwnerOrSuperAdmin = true
): Promise<Response | null> {
  // Vehicle Lookup
  if (path === '/api/weighbridge/vehicle-lookup.php' && request.method === 'GET') {
    const reg = (url.searchParams.get('vehicle_number') || '').trim().toUpperCase();
    if (!reg) return json({ success: true, data: null });
    const vehicle = await db
      .prepare('SELECT * FROM vehicles WHERE company_id = ? AND upper(registration_number) = ? AND is_active = 1 LIMIT 1')
      .bind(companyId, reg)
      .first();
    return json({ success: true, data: vehicle || null });
  }

  // Weighbridge Dispatch
  if (path === '/api/weighbridge/dispatch.php') {
    if (request.method === 'GET') {
      const [biz, rows] = await Promise.all([
        db.prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
        db
          .prepare(
            `SELECT d.*, c.name AS customer_name, m.name AS material_name
             FROM weighbridge_dispatches d
             LEFT JOIN customers c ON c.id = d.customer_id
             LEFT JOIN materials m ON m.id = d.material_id
             WHERE d.company_id = ?
             ORDER BY d.id DESC LIMIT 100`
          )
          .bind(companyId)
          .all(),
      ]);
      const challans = ((rows.results || []) as Array<Record<string, unknown>>).map((r) => ({
        ...r,
        dc_no: r.slip_number,
        tare_weight_mt: Number(r.tare_weight_kg || 0) / 1000,
        gross_weight_mt: Number(r.gross_weight_kg || 0) / 1000,
        net_weight_mt: Number(r.net_weight_kg || 0) / 1000,
        rate_per_mt: Number(r.rate_paise || 0) / 100,
        total_amount: Number(r.total_amount_paise || 0) / 100,
      }));
      const pendingChallans = challans.filter((c) => String(c.status || '').toUpperCase() !== 'COMPLETED');
      return json({
        success: true,
        data: challans,
        challans,
        pending_challans: pendingChallans,
        business: biz || {},
      });
    }

    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const vehicleNumber = String(b.vehicle_number || '').trim().toUpperCase();
      const tareKg = Number(b.tare_weight_kg || 0);
      const grossKg = Number(b.gross_weight_kg || 0);

      if (!vehicleNumber || tareKg <= 0 || grossKg < tareKg) {
        return json(
          { success: false, error: 'Valid vehicle number, tare_weight_kg > 0, and gross_weight_kg >= tare_weight_kg are required.' },
          422
        );
      }

      const netKg = grossKg - tareKg;
      const slipNumber = String(b.slip_number || `WB-D-${Date.now().toString().slice(-6)}`);
      const ratePaise = Number(b.rate_paise || 0);
      const freightPaise = Number(b.freight_paise || 0);
      const totalAmountPaise = Math.round((netKg / 1000) * ratePaise) + freightPaise;

      const res = await db
        .prepare(
          `INSERT INTO weighbridge_dispatches
           (company_id, slip_number, vehicle_number, customer_id, site_id, material_id, tare_weight_kg, gross_weight_kg, net_weight_kg, rate_paise, freight_paise, total_amount_paise, remarks)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`
        )
        .bind(
          companyId,
          slipNumber,
          vehicleNumber,
          b.customer_id ? Number(b.customer_id) : null,
          b.site_id ? Number(b.site_id) : null,
          b.material_id ? Number(b.material_id) : null,
          tareKg,
          grossKg,
          netKg,
          ratePaise,
          freightPaise,
          totalAmountPaise,
          b.remarks || null
        )
        .run();

      return json({ success: true, data: { id: res.meta.last_row_id, slip_number: slipNumber, net_weight_kg: netKg } }, 201);
    }

    if (request.method === 'PUT') {
      const b = (await request.json()) as Record<string, unknown>;
      const id = Number(b.id || 0);
      if (!id) return json({ success: false, error: 'Dispatch id is required.' }, 422);
      if (!isOwnerOrSuperAdmin) {
        const existing = await db.prepare('SELECT status FROM weighbridge_dispatches WHERE id = ? AND company_id = ?').bind(id, companyId).first<{ status: string }>();
        if (existing && String(existing.status || '').toUpperCase() === 'COMPLETED') {
          return json({ success: false, error: { code: 'ANTI_FRAUD_LOCK', message: 'Completed weighbridge slips are locked. Only Owner or Super Admin can edit.' } }, 403);
        }
      }
      await db
        .prepare('UPDATE weighbridge_dispatches SET status = ?, remarks = ? WHERE id = ? AND company_id = ?')
        .bind(b.status || 'COMPLETED', b.remarks || null, id, companyId)
        .run();
      return json({ success: true });
    }
  }

  // Weighbridge Inward
  if (path === '/api/weighbridge/inward.php') {
    if (request.method === 'GET') {
      const [biz, rows] = await Promise.all([
        db.prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
        db
          .prepare(
            `SELECT i.*, s.name AS supplier_name, m.name AS material_name
             FROM weighbridge_inwards i
             LEFT JOIN suppliers s ON s.id = i.supplier_id
             LEFT JOIN materials m ON m.id = i.material_id
             WHERE i.company_id = ?
             ORDER BY i.id DESC LIMIT 100`
          )
          .bind(companyId)
          .all(),
      ]);
      const slips = ((rows.results || []) as Array<Record<string, unknown>>).map((r) => ({
        ...r,
        slip_no: r.slip_number,
        tare_weight_mt: Number(r.tare_weight_kg || 0) / 1000,
        gross_weight_mt: Number(r.gross_weight_kg || 0) / 1000,
        net_weight_mt: Number(r.net_weight_kg || 0) / 1000,
      }));
      const pendingSlips = slips.filter((s) => String(s.status || '').toUpperCase() !== 'COMPLETED');
      return json({
        success: true,
        data: slips,
        slips,
        pending_slips: pendingSlips,
        business: biz || {},
      });
    }

    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const vehicleNumber = String(b.vehicle_number || '').trim().toUpperCase();
      const tareKg = Number(b.tare_weight_kg || 0);
      const grossKg = Number(b.gross_weight_kg || 0);

      if (!vehicleNumber || tareKg <= 0 || grossKg < tareKg) {
        return json(
          { success: false, error: 'Valid vehicle number, tare_weight_kg > 0, and gross_weight_kg >= tare_weight_kg are required.' },
          422
        );
      }

      const netKg = grossKg - tareKg;
      const slipNumber = String(b.slip_number || `WB-I-${Date.now().toString().slice(-6)}`);

      const res = await db
        .prepare(
          `INSERT INTO weighbridge_inwards
           (company_id, slip_number, vehicle_number, supplier_id, material_id, tare_weight_kg, gross_weight_kg, net_weight_kg, remarks)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)`
        )
        .bind(
          companyId,
          slipNumber,
          vehicleNumber,
          b.supplier_id ? Number(b.supplier_id) : null,
          b.material_id ? Number(b.material_id) : null,
          tareKg,
          grossKg,
          netKg,
          b.remarks || null
        )
        .run();

      return json({ success: true, data: { id: res.meta.last_row_id, slip_number: slipNumber, net_weight_kg: netKg } }, 201);
    }

    if (request.method === 'PUT') {
      const b = (await request.json()) as Record<string, unknown>;
      const id = Number(b.id || 0);
      if (!id) return json({ success: false, error: 'Inward id is required.' }, 422);
      if (!isOwnerOrSuperAdmin) {
        const existing = await db.prepare('SELECT status FROM weighbridge_inwards WHERE id = ? AND company_id = ?').bind(id, companyId).first<{ status: string }>();
        if (existing && String(existing.status || '').toUpperCase() === 'COMPLETED') {
          return json({ success: false, error: { code: 'ANTI_FRAUD_LOCK', message: 'Completed inward slips are locked. Only Owner or Super Admin can edit.' } }, 403);
        }
      }
      await db
        .prepare('UPDATE weighbridge_inwards SET status = ?, remarks = ? WHERE id = ? AND company_id = ?')
        .bind(b.status || 'COMPLETED', b.remarks || null, id, companyId)
        .run();
      return json({ success: true });
    }
  }

  // Weighbridge Snapshot (Cloudflare Worker stub without R2)
  if (path === '/api/weighbridge/snapshot.php' && request.method === 'POST') {
    return json({ success: true, data: { path: null } });
  }

  // Weighbridge Offline Sync
  if (path === '/api/weighbridge/sync-offline.php' && request.method === 'POST') {
    const b = (await request.json().catch(() => ({}))) as Record<string, unknown>;
    const items = Array.isArray(b.items) ? b.items : [];
    return json({ success: true, synced: items.length });
  }

  return null;
}
