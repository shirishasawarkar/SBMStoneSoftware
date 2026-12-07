export async function handleOperationsRoutes(
  path: string,
  url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response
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
      const rows = await db
        .prepare(
          `SELECT d.*, c.name AS customer_name, m.name AS material_name
           FROM weighbridge_dispatches d
           LEFT JOIN customers c ON c.id = d.customer_id
           LEFT JOIN materials m ON m.id = d.material_id
           WHERE d.company_id = ?
           ORDER BY d.id DESC LIMIT 100`
        )
        .bind(companyId)
        .all();
      return json({ success: true, data: rows.results || [] });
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
      const rows = await db
        .prepare(
          `SELECT i.*, s.name AS supplier_name, m.name AS material_name
           FROM weighbridge_inwards i
           LEFT JOIN suppliers s ON s.id = i.supplier_id
           LEFT JOIN materials m ON m.id = i.material_id
           WHERE i.company_id = ?
           ORDER BY i.id DESC LIMIT 100`
        )
        .bind(companyId)
        .all();
      return json({ success: true, data: rows.results || [] });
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
  }

  return null;
}
