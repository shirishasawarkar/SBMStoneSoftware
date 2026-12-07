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

  // Settings: Roles & Permissions
  if (path === '/api/settings/roles.php' && request.method === 'GET') {
    const rolesRes = await db
      .prepare('SELECT id, name, slug, description FROM roles WHERE company_id = ? ORDER BY id ASC')
      .bind(companyId)
      .all();
    const roles = (rolesRes.results || []) as Array<Record<string, unknown>>;
    for (const role of roles) {
      const permsRes = await db
        .prepare(
          'SELECT module_name, can_view, can_create, can_edit, can_delete, can_approve FROM role_permissions WHERE role_id = ?'
        )
        .bind(role.id)
        .all();
      role.permissions = (permsRes.results || []).map((p: Record<string, unknown>) => ({
        module_name: p.module_name,
        can_view: Boolean(p.can_view),
        can_create: Boolean(p.can_create),
        can_edit: Boolean(p.can_edit),
        can_delete: Boolean(p.can_delete),
        can_approve: Boolean(p.can_approve),
      }));
    }
    return json({ success: true, roles });
  }

  if (path === '/api/settings/permissions.php' && request.method === 'POST') {
    const b = (await request.json()) as {
      role_id?: number;
      permissions?: Array<{
        module_name: string;
        can_view?: boolean;
        can_create?: boolean;
        can_edit?: boolean;
        can_delete?: boolean;
        can_approve?: boolean;
      }>;
    };
    const roleId = Number(b.role_id || 0);
    if (!roleId || roleId === 1) {
      return json({ success: false, error: { code: 'FORBIDDEN', message: 'Cannot modify Owner permissions.' } }, 403);
    }
    const perms = Array.isArray(b.permissions) ? b.permissions : [];
    for (const p of perms) {
      await db
        .prepare(
          `INSERT INTO role_permissions (role_id, module_name, can_view, can_create, can_edit, can_delete, can_approve)
           VALUES (?, ?, ?, ?, ?, ?, ?)
           ON CONFLICT(role_id, module_name) DO UPDATE SET
             can_view = excluded.can_view,
             can_create = excluded.can_create,
             can_edit = excluded.can_edit,
             can_delete = excluded.can_delete,
             can_approve = excluded.can_approve`
        )
        .bind(
          roleId,
          String(p.module_name || ''),
          p.can_view ? 1 : 0,
          p.can_create ? 1 : 0,
          p.can_edit ? 1 : 0,
          p.can_delete ? 1 : 0,
          p.can_approve ? 1 : 0
        )
        .run();
    }
    return json({ success: true, message: 'Role permissions updated successfully.' });
  }

  // Settings: Business & Plant Details
  if (path === '/api/settings/business.php') {
    if (request.method === 'GET') {
      const row = await db
        .prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1')
        .bind(companyId)
        .first<Record<string, unknown>>();
      const comp = await db
        .prepare('SELECT legal_name, trade_name FROM companies WHERE id = ? LIMIT 1')
        .bind(companyId)
        .first<Record<string, unknown>>();
      const data = row || {};
      return json({
        success: true,
        business: {
          legal_name: data.legal_name ?? comp?.legal_name ?? '',
          trade_name: data.trade_name ?? comp?.trade_name ?? '',
          financial_year: data.financial_year ?? '2026-27',
          phone: data.phone ?? '',
          email: data.email ?? '',
          gstin: data.gstin ?? '',
          pan: data.pan ?? '',
          default_gst_rate: data.default_gst_rate ?? '18',
          default_payment_terms: data.default_payment_terms ?? 'Net 15 Days',
          bank_name: data.bank_name ?? '',
          account_number: data.account_number ?? '',
          ifsc_code: data.ifsc_code ?? '',
          upi_id: data.upi_id ?? '',
          logo_path: data.logo_path ?? null,
        },
        plant: {
          plant_name: data.plant_name ?? '',
          address: data.address ?? '',
          capacity_tph: data.capacity_tph ?? '',
          gps_pin: data.gps_pin ?? '',
          diesel_opening_liters: data.diesel_opening_liters ?? '',
          crusher_license_expiry: data.crusher_license_expiry ?? '',
          pollution_cto_expiry: data.pollution_cto_expiry ?? '',
          mining_lease_expiry: data.mining_lease_expiry ?? '',
        },
      });
    }

    if (request.method === 'POST') {
      const ct = request.headers.get('Content-Type') || '';
      const fields: Record<string, string> = {};
      let uploadedLogoDataUri: string | null = null;
      if (ct.includes('multipart/form-data') || ct.includes('application/x-www-form-urlencoded')) {
        const fd = await request.formData();
        for (const [k, v] of fd.entries()) {
          if (typeof v === 'string') {
            fields[k] = v;
          } else if (v && typeof v === 'object' && 'arrayBuffer' in v && (v as File).size > 0) {
            const file = v as File;
            if (file.size <= 512 * 1024) {
              const bytes = new Uint8Array(await file.arrayBuffer());
              let bin = '';
              for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
              uploadedLogoDataUri = `data:${file.type || 'image/png'};base64,${btoa(bin)}`;
            }
          }
        }
      } else {
        const body = (await request.json().catch(() => ({}))) as Record<string, unknown>;
        for (const [k, v] of Object.entries(body)) {
          if (v !== undefined && v !== null) fields[k] = String(v);
        }
      }

      const existing = await db
        .prepare('SELECT logo_path FROM business_settings WHERE company_id = ? LIMIT 1')
        .bind(companyId)
        .first<{ logo_path: string | null }>();
      const finalLogoPath = uploadedLogoDataUri ?? existing?.logo_path ?? null;

      await db
        .prepare(
          `INSERT INTO business_settings (
             company_id, legal_name, trade_name, financial_year, phone, email, gstin, pan,
             default_gst_rate, default_payment_terms, bank_name, account_number, ifsc_code, upi_id, logo_path,
             plant_name, address, capacity_tph, gps_pin, diesel_opening_liters,
             crusher_license_expiry, pollution_cto_expiry, mining_lease_expiry
           ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
           ON CONFLICT(company_id) DO UPDATE SET
             legal_name = excluded.legal_name,
             trade_name = excluded.trade_name,
             financial_year = excluded.financial_year,
             phone = excluded.phone,
             email = excluded.email,
             gstin = excluded.gstin,
             pan = excluded.pan,
             default_gst_rate = excluded.default_gst_rate,
             default_payment_terms = excluded.default_payment_terms,
             bank_name = excluded.bank_name,
             account_number = excluded.account_number,
             ifsc_code = excluded.ifsc_code,
             upi_id = excluded.upi_id,
             logo_path = excluded.logo_path,
             plant_name = excluded.plant_name,
             address = excluded.address,
             capacity_tph = excluded.capacity_tph,
             gps_pin = excluded.gps_pin,
             diesel_opening_liters = excluded.diesel_opening_liters,
             crusher_license_expiry = excluded.crusher_license_expiry,
             pollution_cto_expiry = excluded.pollution_cto_expiry,
             mining_lease_expiry = excluded.mining_lease_expiry`
        )
        .bind(
          companyId,
          fields.legal_name || '',
          fields.trade_name || '',
          fields.financial_year || '2026-27',
          fields.phone || '',
          fields.email || '',
          fields.gstin || '',
          fields.pan || '',
          fields.default_gst_rate || '18',
          fields.default_payment_terms || '',
          fields.bank_name || '',
          fields.account_number || '',
          fields.ifsc_code || '',
          fields.upi_id || '',
          finalLogoPath,
          fields.plant_name || '',
          fields.address || '',
          fields.capacity_tph || '',
          fields.gps_pin || '',
          fields.diesel_opening_liters || '',
          fields.crusher_license_expiry || '',
          fields.pollution_cto_expiry || '',
          fields.mining_lease_expiry || ''
        )
        .run();

      return json({
        success: true,
        message: 'Business details updated successfully.',
        business: { ...fields, logo_path: finalLogoPath },
      });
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
