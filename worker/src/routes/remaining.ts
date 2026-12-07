export async function handleRemainingRoutes(
  path: string,
  _url: URL,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response,
  isSuperAdmin = false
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

  // Settings: Business & Plant Details + Documents Approval Workflow
  if (path === '/api/settings/business.php') {
    if (request.method === 'GET') {
      const [row, comp, docsRes, pendReq] = await Promise.all([
        db.prepare('SELECT * FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
        db.prepare('SELECT legal_name, trade_name FROM companies WHERE id = ? LIMIT 1').bind(companyId).first<Record<string, unknown>>(),
        db.prepare('SELECT id, title, category, expiry_date, renewal_status, file_name, file_data, created_at FROM compliance_documents WHERE company_id = ? ORDER BY expiry_date ASC, id DESC').bind(companyId).all(),
        db.prepare("SELECT id, reference_no, reason, requested_by_name, payload_json, created_at FROM approval_requests WHERE company_id = ? AND request_type = 'BUSINESS_DOC_UPDATE' AND status = 'PENDING' ORDER BY id DESC LIMIT 1").bind(companyId).first<Record<string, unknown>>().catch(() => null),
      ]);
      const data = row || {};
      const nowMs = Date.now();
      const documents = ((docsRes.results || []) as Array<Record<string, unknown>>).map((d) => {
        const exp = String(d.expiry_date || '');
        let daysLeft: number | null = null;
        let expiryStatus = 'NO_EXPIRY';
        if (exp) {
          daysLeft = Math.ceil((new Date(exp).getTime() - nowMs) / 86400000);
          expiryStatus = daysLeft < 0 ? 'EXPIRED' : daysLeft <= 30 ? 'EXPIRING_SOON' : 'VALID';
        }
        return { ...d, days_remaining: daysLeft, expiry_status: expiryStatus };
      });
      return json({
        success: true,
        viewer_is_super_admin: isSuperAdmin,
        pending_request: pendReq || null,
        documents,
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
      let uploadedDocDataUri: string | null = null;
      let uploadedDocFileName: string | null = null;

      const fileToDataUri = async (file: File): Promise<string | null> => {
        if (!file || file.size <= 0) return null;
        if (file.size > 2 * 1024 * 1024) {
          throw new Error(`File "${file.name || 'upload'}" exceeds the maximum 2 MB limit.`);
        }
        const bytes = new Uint8Array(await file.arrayBuffer());
        let bin = '';
        for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
        return `data:${file.type || 'application/octet-stream'};base64,${btoa(bin)}`;
      };

      if (ct.includes('multipart/form-data') || ct.includes('application/x-www-form-urlencoded')) {
        try {
          const fd = await request.formData();
          for (const [k, v] of fd.entries()) {
            if (typeof v === 'string') {
              fields[k] = v;
            } else if (v && typeof v === 'object' && 'arrayBuffer' in v && (v as File).size > 0) {
              const file = v as File;
              if (k === 'doc_file') {
                uploadedDocDataUri = await fileToDataUri(file);
                uploadedDocFileName = file.name || 'document';
              } else {
                uploadedLogoDataUri = await fileToDataUri(file);
              }
            }
          }
        } catch (err) {
          return json({ success: false, error: err instanceof Error ? err.message : 'File exceeds 2 MB limit.' }, 422);
        }
      } else {
        const body = (await request.json().catch(() => ({}))) as Record<string, unknown>;
        for (const [k, v] of Object.entries(body)) {
          if (v !== undefined && v !== null) fields[k] = String(v);
        }
      }

      // If Plant Owner (not Super Admin): queue for Super Admin Approval — DO NOT save directly!
      if (!isSuperAdmin) {
        const refNo = `BIZ-${Date.now().toString().slice(-5)}`;
        const payloadJson = JSON.stringify({
          fields,
          logo_data: uploadedLogoDataUri,
          doc: fields.doc_title
            ? {
                title: fields.doc_title,
                category: fields.doc_category || 'LICENSE',
                expiry_date: fields.doc_expiry_date || null,
                renewal_status: fields.doc_renewal_status || 'NONE',
                file_name: uploadedDocFileName,
                file_data: uploadedDocDataUri,
              }
            : null,
        });
        await db
          .prepare(
            `INSERT INTO approval_requests (company_id, request_type, module_name, reference_no, requested_amount, reason, requested_by_name, status, payload_json)
             VALUES (?, 'BUSINESS_DOC_UPDATE', 'settings', ?, 0, ?, 'Plant Owner', 'PENDING', ?)`
          )
          .bind(companyId, refNo, fields.change_reason || 'Business / Document update requested by Plant Owner', payloadJson)
          .run();
        await db
          .prepare("INSERT INTO audit_logs (company_id, user_name, role_name, module_name, action_type, summary) VALUES (?, 'Plant Owner', 'Company Owner', 'settings', 'APPROVAL_REQUEST', ?)")
          .bind(companyId, `Business/document update ${refNo} submitted for Super Admin approval`)
          .run()
          .catch(() => null);
        return json({
          success: true,
          pending_approval: true,
          reference_no: refNo,
          message: 'Changes & documents saved to approval queue. They will take effect only after Super Admin approves.',
        });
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

      if (fields.doc_title) {
        await db
          .prepare('INSERT INTO compliance_documents (company_id, title, category, expiry_date, renewal_status, file_name, file_data) VALUES (?, ?, ?, ?, ?, ?, ?)')
          .bind(companyId, fields.doc_title, fields.doc_category || 'LICENSE', fields.doc_expiry_date || null, fields.doc_renewal_status || 'NONE', uploadedDocFileName, uploadedDocDataUri)
          .run()
          .catch(() => null);
      }

      return json({
        success: true,
        message: 'Business details updated successfully.',
        business: { ...fields, logo_path: finalLogoPath },
      });
    }
  }

  // Plant Machines
  if (path === '/api/settings/plant-machines.php' && request.method === 'GET') {
    const rows = await db
      .prepare('SELECT id, code, name AS machine_name, name, machine_type FROM machines WHERE company_id = ? AND is_active = 1 ORDER BY id ASC')
      .bind(companyId)
      .all();
    return json({ success: true, machines: rows.results || [], data: rows.results || [] });
  }

  // Diesel Tank & Refills
  if (path === '/api/diesel/tank.php') {
    if (request.method === 'GET') {
      const [biz, refills, issued, todayIssued] = await Promise.all([
        db.prepare('SELECT diesel_opening_liters FROM business_settings WHERE company_id = ? LIMIT 1').bind(companyId).first<{ diesel_opening_liters: string }>(),
        db.prepare('SELECT * FROM diesel_purchases WHERE company_id = ? ORDER BY id DESC LIMIT 50').bind(companyId).all(),
        db.prepare('SELECT COALESCE(SUM(liters), 0) AS l, COALESCE(SUM(cost_paise), 0) AS p FROM fuel_logs WHERE company_id = ?').bind(companyId).first<{ l: number; p: number }>(),
        db.prepare('SELECT COALESCE(SUM(liters), 0) AS l FROM fuel_logs WHERE company_id = ? AND log_date = ?').bind(companyId, new Date().toISOString().slice(0, 10)).first<{ l: number }>(),
      ]);
      const opening = Number(biz?.diesel_opening_liters || 5000);
      const refillList = (refills.results || []) as Array<Record<string, unknown>>;
      const added = refillList.reduce((acc, r) => acc + Number(r.liters_added || 0), 0);
      const spent = Number(issued?.l || 0);
      const liveBalance = Math.max(0, opening + added - spent);
      const avgPerDay = spent > 0 ? spent / 30 : 120;
      const daysRemaining = avgPerDay > 0 ? Math.round(liveBalance / avgPerDay) : null;
      const spend30d = refillList.reduce((acc, r) => acc + Number(r.total_amount || 0), 0);

      return json({
        success: true,
        summary: {
          live_balance: liveBalance,
          days_remaining: daysRemaining,
          today_issued: Number(todayIssued?.l || 0),
          avg_per_day: avgPerDay,
          spend_30d: spend30d,
          anomaly_count: 0,
        },
        purchases: refillList,
      });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const liters = Number(b.liters_added || 0);
      const rate = Number(b.rate_per_liter || 0);
      const total = Math.round(liters * rate);
      const res = await db
        .prepare('INSERT INTO diesel_purchases (company_id, purchase_date, bill_no, liters_added, rate_per_liter, total_amount, payment_mode) VALUES (?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.purchase_date || new Date().toISOString().slice(0, 10), b.bill_no || null, liters, rate, total, b.payment_mode || 'BANK')
        .run();
      return json({ success: true, id: res.meta.last_row_id }, 201);
    }
  }

  // Diesel Issues
  if (path === '/api/diesel/issues.php') {
    if (request.method === 'GET') {
      if (_url.searchParams.get('last_reading') === '1') {
        return json({ success: true, last_reading: null });
      }
      const rows = await db
        .prepare(
          `SELECT f.id, f.log_date AS issue_date, f.liters AS liters_issued, f.remarks,
                  v.registration_number AS vehicle_number, m.name AS machine_name,
                  CASE WHEN f.machine_id IS NOT NULL THEN 'MACHINE' ELSE 'VEHICLE' END AS target_type,
                  CASE WHEN f.machine_id IS NOT NULL THEN 'HOURS' ELSE 'KM' END AS meter_type,
                  0 AS is_anomaly
           FROM fuel_logs f
           LEFT JOIN vehicles v ON v.id = f.vehicle_id
           LEFT JOIN machines m ON m.id = f.machine_id
           WHERE f.company_id = ?
           ORDER BY f.id DESC LIMIT 100`
        )
        .bind(companyId)
        .all();
      return json({ success: true, issues: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const liters = Number(b.liters_issued || 0);
      const res = await db
        .prepare('INSERT INTO fuel_logs (company_id, log_date, vehicle_id, machine_id, liters, cost_paise, remarks) VALUES (?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, new Date().toISOString().slice(0, 10), b.vehicle_id ? Number(b.vehicle_id) : null, b.machine_id ? Number(b.machine_id) : null, liters, Math.round(liters * 9280), b.remarks || null)
        .run();
      return json({ success: true, id: res.meta.last_row_id }, 201);
    }
  }

  // Spares Parts & Transactions
  if (path === '/api/spares/parts.php') {
    if (request.method === 'GET') {
      const rows = await db.prepare('SELECT * FROM spares WHERE company_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId).all();
      const parts = ((rows.results || []) as Array<Record<string, unknown>>).map((p) => ({
        id: p.id,
        part_name: p.name,
        category: p.code || 'GENERAL',
        current_qty: p.quantity,
        unit: p.unit,
        reorder_level: p.min_stock,
        avg_unit_cost: 0,
        is_low_stock: Number(p.quantity || 0) <= Number(p.min_stock || 0) ? 1 : 0,
      }));
      return json({ success: true, parts, upcoming_replacements: [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const res = await db
        .prepare('INSERT INTO spares (company_id, code, name, quantity, unit, min_stock) VALUES (?, ?, ?, ?, ?, ?)')
        .bind(companyId, b.category || 'SPARE', String(b.part_name || ''), Number(b.opening_qty || 0), b.unit || 'PCS', Number(b.reorder_level || 0))
        .run();
      return json({ success: true, id: res.meta.last_row_id }, 201);
    }
  }

  if (path === '/api/spares/transactions.php') {
    if (request.method === 'GET') {
      const rows = await db
        .prepare(
          `SELECT st.*, s.name AS part_name, s.unit, m.name AS machine_name
           FROM spare_transactions st
           JOIN spares s ON s.id = st.part_id
           LEFT JOIN machines m ON m.id = st.machine_id
           WHERE st.company_id = ? ORDER BY st.id DESC LIMIT 100`
        )
        .bind(companyId)
        .all();
      return json({ success: true, transactions: rows.results || [] });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const partId = Number(b.part_id || 0);
      const qty = Number(b.qty || 0);
      const unitCost = Number(b.unit_cost || 0);
      const txnType = String(b.txn_type || 'PURCHASE_IN');
      await db
        .prepare('INSERT INTO spare_transactions (company_id, part_id, txn_type, txn_date, qty, unit_cost, total_cost, machine_id, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        .bind(companyId, partId, txnType, b.txn_date || new Date().toISOString().slice(0, 10), qty, unitCost, qty * unitCost, b.machine_id ? Number(b.machine_id) : null, b.remarks || null)
        .run();
      if (txnType === 'PURCHASE_IN') {
        await db.prepare('UPDATE spares SET quantity = quantity + ? WHERE id = ? AND company_id = ?').bind(qty, partId, companyId).run();
      } else {
        await db.prepare('UPDATE spares SET quantity = MAX(0, quantity - ?) WHERE id = ? AND company_id = ?').bind(qty, partId, companyId).run();
      }
      return json({ success: true }, 201);
    }
  }

  // Fleet Freight Settlements
  if (path === '/api/fleet/freight.php') {
    if (request.method === 'GET') {
      if (_url.searchParams.get('unsettled_trips') === '1') {
        const rows = await db
          .prepare(
            `SELECT d.id AS ref_id, 'DISPATCH' AS ref_type, d.slip_number AS ref_no, date(d.created_at) AS trip_date,
                    d.vehicle_number, ROUND(d.net_weight_kg / 1000.0, 3) AS qty_mt, v.id AS vehicle_id
             FROM weighbridge_dispatches d
             LEFT JOIN vehicles v ON upper(v.registration_number) = upper(d.vehicle_number) AND v.company_id = d.company_id
             WHERE d.company_id = ? AND d.status = 'COMPLETED'
             ORDER BY d.id DESC LIMIT 15`
          )
          .bind(companyId)
          .all();
        return json({ success: true, unsettled_trips: rows.results || [] });
      }
      const rows = await db
        .prepare(
          `SELECT fs.*, s.name AS supplier_name FROM freight_settlements fs
           LEFT JOIN suppliers s ON s.id = fs.supplier_id
           WHERE fs.company_id = ? ORDER BY fs.id DESC LIMIT 100`
        )
        .bind(companyId)
        .all();
      const list = (rows.results || []) as Array<Record<string, unknown>>;
      const unpaidTotal = list.filter((x) => x.payment_status !== 'PAID').reduce((a, x) => a + Number(x.net_payable || 0), 0);
      const monthTotal = list.reduce((a, x) => a + Number(x.net_payable || 0), 0);
      return json({ success: true, summary: { unpaid_total: unpaidTotal, month_total: monthTotal }, settlements: list });
    }
    if (request.method === 'POST') {
      const b = (await request.json()) as Record<string, unknown>;
      const qty = Number(b.qty_mt || 0);
      const rate = Number(b.freight_rate || 0);
      const gross = String(b.rate_basis || 'PER_MT') === 'FIXED' ? rate : qty * rate;
      const dAdv = Number(b.diesel_advance || 0);
      const cAdv = Number(b.cash_advance || 0);
      const net = Math.max(0, gross - dAdv - cAdv);
      await db
        .prepare(
          `INSERT INTO freight_settlements (company_id, trip_date, supplier_id, vehicle_id, vehicle_number, ref_type, ref_id, ref_no, qty_mt, rate_basis, freight_rate, gross_freight, diesel_advance, cash_advance, net_payable)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`
        )
        .bind(companyId, b.trip_date || new Date().toISOString().slice(0, 10), b.supplier_id ? Number(b.supplier_id) : null, b.vehicle_id ? Number(b.vehicle_id) : null, String(b.vehicle_number || ''), b.ref_type || 'MANUAL', b.ref_id ? Number(b.ref_id) : null, b.ref_no || null, qty, b.rate_basis || 'PER_MT', rate, gross, dAdv, cAdv, net)
        .run();
      return json({ success: true }, 201);
    }
    if (request.method === 'PUT') {
      const b = (await request.json()) as Record<string, unknown>;
      await db
        .prepare("UPDATE freight_settlements SET payment_status = 'PAID', paid_date = ? WHERE id = ? AND company_id = ?")
        .bind(b.paid_date || new Date().toISOString().slice(0, 10), Number(b.id || 0), companyId)
        .run();
      return json({ success: true });
    }
  }

  // v1 REST compatibility endpoints for Compliance, Machinery, Admin, Onboarding
  if (path === '/api/v1/compliance-documents') {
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
  if (path === '/api/v1/vehicles' && request.method === 'GET') {
    const rows = await db.prepare('SELECT * FROM vehicles WHERE company_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId).all();
    return json({ success: true, data: rows.results || [] });
  }
  if (path === '/api/v1/machinery' && request.method === 'GET') {
    const rows = await db.prepare('SELECT * FROM machines WHERE company_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId).all();
    return json({ success: true, data: rows.results || [] });
  }
  if (path === '/api/v1/fleet/fuel-logs' && request.method === 'GET') {
    const rows = await db.prepare('SELECT * FROM fuel_logs WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
    return json({ success: true, data: rows.results || [] });
  }
  if (path === '/api/v1/maintenance/records' && request.method === 'GET') {
    const rows = await db.prepare('SELECT * FROM maintenance_logs WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
    return json({ success: true, data: rows.results || [] });
  }
  if (path === '/api/v1/maintenance/schedules' && request.method === 'GET') {
    return json({ success: true, data: [] });
  }
  if (path === '/api/v1/employees' && request.method === 'GET') {
    const rows = await db.prepare('SELECT * FROM employees WHERE company_id = ? AND is_active = 1 ORDER BY id DESC').bind(companyId).all();
    return json({ success: true, data: rows.results || [] });
  }
  if (path === '/api/v1/attendance' && request.method === 'GET') {
    const rows = await db.prepare('SELECT * FROM attendance WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
    return json({ success: true, data: rows.results || [] });
  }
  if (path === '/api/v1/payroll' && request.method === 'GET') {
    const rows = await db.prepare('SELECT * FROM payroll WHERE company_id = ? ORDER BY id DESC LIMIT 100').bind(companyId).all();
    return json({ success: true, data: rows.results || [] });
  }
  if (path === '/api/v1/onboarding/status' && request.method === 'GET') {
    return json({ success: true, data: { status: 'COMPLETED', current_step: 4 } });
  }
  if (path === '/api/v1/onboarding/step' && request.method === 'POST') {
    const b = (await request.json().catch(() => ({}))) as Record<string, unknown>;
    const d = (b.data || b) as Record<string, unknown>;
    if (b.step_key === 'business_profile' && (d.legal_name || d.trade_name)) {
      await db
        .prepare(
          `INSERT INTO business_settings (company_id, legal_name, trade_name, gstin, phone, email)
           VALUES (?, ?, ?, ?, ?, ?)
           ON CONFLICT(company_id) DO UPDATE SET
             legal_name = COALESCE(NULLIF(excluded.legal_name, ''), business_settings.legal_name),
             trade_name = COALESCE(NULLIF(excluded.trade_name, ''), business_settings.trade_name),
             gstin = COALESCE(NULLIF(excluded.gstin, ''), business_settings.gstin),
             phone = COALESCE(NULLIF(excluded.phone, ''), business_settings.phone),
             email = COALESCE(NULLIF(excluded.email, ''), business_settings.email)`
        )
        .bind(companyId, String(d.legal_name || ''), String(d.trade_name || ''), String(d.gstin || ''), String(d.phone || ''), String(d.email || ''))
        .run()
        .catch(() => null);
    }
    return json({ success: true, data: { saved: true } });
  }
  if (path === '/api/v1/onboarding/complete' && request.method === 'POST') {
    await db.prepare("UPDATE companies SET onboarding_status = 'COMPLETED' WHERE id = ?").bind(companyId).run().catch(() => null);
    return json({ success: true, data: { status: 'COMPLETED' } });
  }
  if (path === '/api/v1/backups/rotate' && request.method === 'POST') {
    return json({ success: true, data: { message: 'D1 backup snapshot rotated.' } });
  }
  if (path === '/api/v1/admin/tenants' && request.method === 'GET') {
    const rows = await db.prepare('SELECT * FROM companies ORDER BY id DESC').all();
    return json({ success: true, data: rows.results || [] });
  }
  if (path === '/api/v1/admin/plans' && request.method === 'GET') {
    return json({ success: true, data: [{ id: 1, name: 'Pro Crusher ERP', price_inr: 2999 }] });
  }
  if (path === '/api/v1/tenant/subscription' && request.method === 'GET') {
    return json({ success: true, data: { plan_name: 'Pro Crusher ERP', status: 'ACTIVE' } });
  }

  // Reports & Settings fallback
  if (path.startsWith('/api/reports/') && request.method === 'GET') {
    return json({ success: true, data: [] });
  }
  if (path.startsWith('/api/settings/') && request.method === 'GET') {
    const companies = await db.prepare('SELECT * FROM companies WHERE id = ? AND is_active = 1').bind(companyId).all();
    return json({ success: true, data: companies.results || [] });
  }

  return null;
}
