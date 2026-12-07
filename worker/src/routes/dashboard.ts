export async function handleDashboardRoutes(
  path: string,
  request: Request,
  db: D1Database,
  companyId: number,
  json: (data: unknown, status?: number) => Response
): Promise<Response | null> {
  if (path === '/api/settings/dashboard-summary.php' && request.method === 'GET') {
    const [customers, suppliers, vehicles, materials] = await Promise.all([
      db.prepare('SELECT COUNT(*) as c FROM customers WHERE company_id = ? AND is_active = 1').bind(companyId).first<{ c: number }>(),
      db.prepare('SELECT COUNT(*) as c FROM suppliers WHERE company_id = ? AND is_active = 1').bind(companyId).first<{ c: number }>(),
      db.prepare('SELECT COUNT(*) as c FROM vehicles WHERE company_id = ? AND is_active = 1').bind(companyId).first<{ c: number }>(),
      db.prepare('SELECT COUNT(*) as c FROM materials WHERE company_id = ? AND is_active = 1').bind(companyId).first<{ c: number }>(),
    ]);

    return json({
      success: true,
      data: {
        today_dispatches: 0,
        today_tonnage: 0,
        today_revenue_paise: 0,
        pending_invoices: 0,
        counts: {
          customers: customers?.c ?? 0,
          suppliers: suppliers?.c ?? 0,
          vehicles: vehicles?.c ?? 0,
          materials: materials?.c ?? 0,
        },
      },
    });
  }

  if (path === '/api/analytics/activity-feed.php' && request.method === 'GET') {
    return json({
      success: true,
      data: [],
    });
  }

  if (path === '/api/notifications/index.php' && request.method === 'GET') {
    const rows = await db
      .prepare('SELECT id, title, message, severity, is_read, created_at FROM notifications WHERE company_id = ? ORDER BY id DESC LIMIT 20')
      .bind(companyId)
      .all();
    return json({
      success: true,
      data: rows.results || [],
    });
  }

  return null;
}
