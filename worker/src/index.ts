import { handleDashboardRoutes } from './routes/dashboard';
import { handleMastersRoutes } from './routes/masters';
import { handleOperationsRoutes } from './routes/operations';
import { handleInventoryProductionRoutes } from './routes/inventory_production';
import { handleInvoicingRoutes } from './routes/invoicing';
import { handleHrQuarryRoyaltyRoutes } from './routes/hr_quarry_royalty';
import { handleFinanceCommercialRoutes } from './routes/finance_commercial';
import { handleRemainingRoutes } from './routes/remaining';
import { handleAnalyticsReportsRoutes } from './routes/analytics_reports';
import { handleV1CompatRoutes } from './routes/v1_compat';

export interface Env {
  DB: D1Database;
  ASSETS: Fetcher;
}

export interface SessionContext {
  userId: number;
  companyId: number;
  plantId: number | null;
  roleCode: string;
  realRoleCode: string;
  isSuperAdmin: boolean;
  isViewOnly: boolean;
}

const SESSION_COOKIE = 'sbm_stone_session';

function jsonResponse(data: unknown, status = 200, headers: Record<string, string> = {}): Response {
  return new Response(JSON.stringify(data), {
    status,
    headers: {
      'Content-Type': 'application/json; charset=utf-8',
      'X-Content-Type-Options': 'nosniff',
      ...headers,
    },
  });
}

function getCookie(request: Request, name: string): string | null {
  const cookieHeader = request.headers.get('Cookie');
  if (!cookieHeader) return null;
  for (const part of cookieHeader.split(';')) {
    const [k, ...v] = part.trim().split('=');
    if (k === name) return decodeURIComponent(v.join('='));
  }
  return null;
}

function randomHex(bytes = 24): string {
  const arr = new Uint8Array(bytes);
  crypto.getRandomValues(arr);
  return Array.from(arr, (b) => b.toString(16).padStart(2, '0')).join('');
}

async function verifyPassword(password: string, storedHash: string): Promise<boolean> {
  if (storedHash.startsWith('plain:')) {
    return password === storedHash.slice(6);
  }
  return password === storedHash;
}

export async function getRoleAndPermissions(
  db: D1Database,
  companyId: number,
  roleCode: string,
  isSuperAdmin = false
): Promise<{
  roleId: number;
  roleName: string;
  isOwner: boolean;
  permissions: Record<string, { view: boolean; create: boolean; edit: boolean; delete: boolean; approve: boolean }>;
}> {
  const normalized = (roleCode || 'OWNER').toUpperCase();
  const isOwner = isSuperAdmin || normalized === 'OWNER' || normalized === 'SUPER_ADMIN';

  const lookupSlug = normalized === 'SUPER_ADMIN' ? 'OWNER' : normalized;
  const roleRow = await db
    .prepare('SELECT id, name, slug FROM roles WHERE company_id = ? AND upper(slug) = ? LIMIT 1')
    .bind(companyId, lookupSlug)
    .first<{ id: number; name: string; slug: string }>();

  const roleId = isOwner ? 1 : roleRow?.id ?? 2;
  const roleName =
    normalized === 'SUPER_ADMIN'
      ? 'Super Admin'
      : roleRow?.name ?? (isOwner ? 'Company Owner' : normalized);

  const permissions: Record<
    string,
    { view: boolean; create: boolean; edit: boolean; delete: boolean; approve: boolean }
  > = {};

  if (roleRow?.id) {
    const permsRes = await db
      .prepare(
        'SELECT module_name, can_view, can_create, can_edit, can_delete, can_approve FROM role_permissions WHERE role_id = ?'
      )
      .bind(roleRow.id)
      .all();
    for (const p of (permsRes.results || []) as Array<Record<string, unknown>>) {
      const mod = String(p.module_name || '').trim();
      if (!mod) continue;
      permissions[mod] = {
        view: isOwner || Boolean(p.can_view),
        create: isOwner || Boolean(p.can_create),
        edit: isOwner || Boolean(p.can_edit),
        delete: isOwner || Boolean(p.can_delete),
        approve: isOwner || Boolean(p.can_approve),
      };
    }
  }

  if (isOwner) {
    for (const m of [
      'weighbridge',
      'dispatch',
      'production',
      'inventory',
      'invoicing',
      'accounts',
      'diesel_spares',
      'reports',
      'settings',
    ]) {
      permissions[m] = { view: true, create: true, edit: true, delete: true, approve: true };
    }
  }

  return { roleId, roleName, isOwner, permissions };
}

export default {
  async fetch(request: Request, env: Env): Promise<Response> {
    const url = new URL(request.url);
    const path = url.pathname.replace(/^\/SBM(?=\/)/i, '');
    const isHttps = url.protocol === 'https:';

    if (path === '/api/v1/health' || path === '/api/health') {
      return jsonResponse({
        success: true,
        data: {
          status: 'healthy',
          runtime: 'cloudflare-workers-d1',
          database: 'sbm-stone-erp',
        },
      });
    }

    if (path.startsWith('/api/')) {
      if (request.method === 'OPTIONS') {
        return new Response(null, { status: 204 });
      }

      // GET /api/v1/auth/csrf
      if (path === '/api/v1/auth/csrf' && request.method === 'GET') {
        return jsonResponse({
          success: true,
          data: { csrf_token: randomHex(32) },
        });
      }

      // POST /api/v1/auth/register
      if (path === '/api/v1/auth/register' && request.method === 'POST') {
        let body: Record<string, unknown> = {};
        try {
          body = (await request.json()) as Record<string, unknown>;
        } catch {
          return jsonResponse({ success: false, error: { code: 'BAD_REQUEST', message: 'Invalid JSON.' } }, 400);
        }

        const businessName = String(body.business_name || '').trim();
        const fullName = String(body.full_name || '').trim();
        const mobile = String(body.mobile || '').trim();
        const email = String(body.email || (mobile ? `${mobile}@sbmstone.local` : '')).trim().toLowerCase();
        const password = String(body.password || '');

        if (!businessName || !fullName || !mobile || password.length < 6) {
          return jsonResponse(
            {
              success: false,
              error: {
                code: 'VALIDATION_ERROR',
                message: 'Business name, owner name, 10-digit mobile, and password (min 6 chars) are required.',
              },
            },
            422
          );
        }

        const existingUser = await env.DB.prepare('SELECT id FROM users WHERE lower(email) = ? OR phone = ? LIMIT 1')
          .bind(email, mobile)
          .first<{ id: number }>();
        if (existingUser) {
          return jsonResponse(
            { success: false, error: { code: 'DUPLICATE_USER', message: 'Email or mobile is already registered.' } },
            409
          );
        }

        const code = `SBM-${Date.now().toString().slice(-5)}`;
        const compRes = await env.DB.prepare(
          `INSERT INTO companies (code, legal_name, trade_name, base_currency, tenant_status, is_active)
           VALUES (?, ?, ?, 'INR', 'ACTIVE', 1)`
        )
          .bind(code, businessName, businessName)
          .run();
        const companyId = Number(compRes.meta.last_row_id);

        const userRes = await env.DB.prepare(
          `INSERT INTO users (email, phone, full_name, password_hash, is_super_admin, is_active)
           VALUES (?, ?, ?, ?, 0, 1)`
        )
          .bind(email, mobile, fullName, `plain:${password}`)
          .run();
        const userId = Number(userRes.meta.last_row_id);

        await env.DB.prepare(
          `INSERT INTO user_company_roles (user_id, company_id, role_code, role_name, all_plants, is_active)
           VALUES (?, ?, 'OWNER', 'Company Owner', 1, 1)`
        )
          .bind(userId, companyId)
          .run();

        await env.DB.prepare(
          `INSERT INTO roles (company_id, name, slug, description)
           VALUES (?, 'Super Admin (Owner)', 'OWNER', 'Full unrestricted access across all modules.')`
        )
          .bind(companyId)
          .run();

        const sessionId = randomHex(24);
        const csrfToken = randomHex(32);
        const expiresAt = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString();

        await env.DB.prepare(
          'INSERT INTO sessions (id, user_id, company_id, plant_id, role_code, csrf_token, expires_at) VALUES (?, ?, ?, NULL, ?, ?, ?)'
        )
          .bind(sessionId, userId, companyId, 'OWNER', csrfToken, expiresAt)
          .run();

        const cookie = `${SESSION_COOKIE}=${sessionId}; Path=/; HttpOnly; SameSite=Lax;${isHttps ? ' Secure;' : ''} Max-Age=604800`;
        return jsonResponse(
          {
            success: true,
            data: {
              user: { id: userId, email, full_name: fullName, phone: mobile, is_super_admin: false },
              active_context: { company_id: companyId, plant_id: null, role_code: 'OWNER' },
              onboarding_status: 'COMPLETED',
              csrf_token: csrfToken,
            },
          },
          201,
          { 'Set-Cookie': cookie }
        );
      }

      // POST /api/v1/auth/login
      if (path === '/api/v1/auth/login' && request.method === 'POST') {
        let body: Record<string, unknown> = {};
        try {
          body = (await request.json()) as Record<string, unknown>;
        } catch {
          return jsonResponse({ success: false, error: { code: 'BAD_REQUEST', message: 'Invalid JSON.' } }, 400);
        }

        const identifier = String(body.identifier || body.email || '').trim().toLowerCase();
        const password = String(body.password || '');

        if (!identifier || !password) {
          return jsonResponse(
            {
              success: false,
              error: {
                code: 'VALIDATION_ERROR',
                message: 'Validation failed.',
                details: {
                  email: !identifier ? ['Email or mobile number is required.'] : [],
                  password: !password ? ['This field is required.'] : [],
                },
              },
            },
            422
          );
        }

        const user = await env.DB.prepare(
          'SELECT id, email, phone, full_name, password_hash, is_super_admin, is_active FROM users WHERE lower(email) = ? OR phone = ? LIMIT 1'
        )
          .bind(identifier, identifier)
          .first<{
            id: number;
            email: string;
            phone: string;
            full_name: string;
            password_hash: string;
            is_super_admin: number;
            is_active: number;
          }>();

        if (!user || !user.is_active || !(await verifyPassword(password, user.password_hash))) {
          return jsonResponse(
            {
              success: false,
              error: { code: 'INVALID_CREDENTIALS', message: 'Invalid email/mobile or password.' },
            },
            401
          );
        }

        const companiesResult = await env.DB.prepare(
          `SELECT c.id, c.code, c.legal_name, c.trade_name, c.base_currency, c.tenant_status,
                  c.is_active, COALESCE(c.onboarding_status, 'COMPLETED') AS onboarding_status,
                  ucr.role_code, ucr.role_name, ucr.all_plants,
                  ucr.id AS ucr_id, ucr.plant_id
           FROM user_company_roles ucr
           JOIN companies c ON c.id = ucr.company_id
           WHERE ucr.user_id = ? AND ucr.is_active = 1 AND c.is_active = 1`
        )
          .bind(user.id)
          .all();

        const companies = (companiesResult.results || []) as Array<Record<string, unknown>>;
        const firstCompany = companies[0];
        if (!firstCompany) {
          return jsonResponse(
            { success: false, error: { code: 'NO_COMPANY', message: 'No active company assigned.' } },
            403
          );
        }

        const sessionId = randomHex(24);
        const csrfToken = randomHex(32);
        const expiresAt = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString();

        await env.DB.prepare(
          'INSERT INTO sessions (id, user_id, company_id, plant_id, role_code, csrf_token, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )
          .bind(
            sessionId,
            user.id,
            firstCompany.id,
            firstCompany.plant_id ?? null,
            firstCompany.role_code,
            csrfToken,
            expiresAt
          )
          .run();

        const roleInfo = await getRoleAndPermissions(
          env.DB,
          Number(firstCompany.id),
          String(firstCompany.role_code || 'OWNER'),
          Boolean(user.is_super_admin)
        );

        const cookie = `${SESSION_COOKIE}=${sessionId}; Path=/; HttpOnly; SameSite=Lax;${isHttps ? ' Secure;' : ''} Max-Age=604800`;

        return jsonResponse(
          {
            success: true,
            data: {
              user: {
                id: user.id,
                email: user.email,
                full_name: user.full_name,
                phone: user.phone,
                is_super_admin: Boolean(user.is_super_admin),
              },
              active_context: {
                company_id: firstCompany.id,
                plant_id: firstCompany.plant_id ?? null,
                role_code: firstCompany.role_code,
              },
              companies,
              permissions: roleInfo.permissions,
              onboarding_status:
                !user.is_super_admin && String(firstCompany.role_code || '').toUpperCase() === 'OWNER'
                  ? (firstCompany.onboarding_status || 'COMPLETED')
                  : 'COMPLETED',
              csrf_token: csrfToken,
            },
          },
          200,
          { 'Set-Cookie': cookie }
        );
      }

      // GET /api/v1/auth/me and GET /api/auth/me.php
      if ((path === '/api/v1/auth/me' || path === '/api/auth/me.php') && request.method === 'GET') {
        const sid = getCookie(request, SESSION_COOKIE);
        if (!sid) {
          return jsonResponse(
            { success: false, error: { code: 'UNAUTHENTICATED', message: 'Authentication is required.' } },
            401
          );
        }

        const session = await env.DB.prepare(
          `SELECT s.id, s.user_id, s.company_id, s.plant_id, s.role_code, s.csrf_token, s.expires_at,
                  u.email, u.phone, u.full_name, u.is_super_admin,
                  c.legal_name, c.trade_name,
                  COALESCE(ucr.role_code, s.role_code) AS real_role_code
           FROM sessions s
           JOIN users u ON u.id = s.user_id
           JOIN companies c ON c.id = s.company_id
           LEFT JOIN user_company_roles ucr ON ucr.user_id = s.user_id AND ucr.company_id = s.company_id AND ucr.is_active = 1
           WHERE s.id = ? AND s.expires_at > datetime('now') LIMIT 1`
        )
          .bind(sid)
          .first<Record<string, unknown>>();

        if (!session) {
          return jsonResponse(
            { success: false, error: { code: 'UNAUTHENTICATED', message: 'Authentication is required.' } },
            401
          );
        }

        const companiesResult = await env.DB.prepare(
          `SELECT c.id, c.code, c.legal_name, c.trade_name, c.base_currency, c.tenant_status,
                  c.is_active, ucr.role_code, ucr.role_name, ucr.all_plants, ucr.plant_id
           FROM user_company_roles ucr
           JOIN companies c ON c.id = ucr.company_id
           WHERE ucr.user_id = ? AND ucr.is_active = 1 AND c.is_active = 1`
        )
          .bind(session.user_id)
          .all();

        const isSuperAdmin = Boolean(session.is_super_admin);
        const realRoleCode = String(session.real_role_code || session.role_code || 'OWNER').toUpperCase();
        const actingRoleCode = String(session.role_code || realRoleCode).toUpperCase();
        const isActingAsRole = actingRoleCode !== realRoleCode;
        const canSwitchRole = isSuperAdmin || realRoleCode === 'OWNER';
        const isViewOnly = !isSuperAdmin && realRoleCode === 'OWNER' && isActingAsRole;

        const roleInfo = await getRoleAndPermissions(
          env.DB,
          Number(session.company_id),
          actingRoleCode,
          isActingAsRole ? false : isSuperAdmin
        );

        if (path === '/api/auth/me.php') {
          return jsonResponse({
            success: true,
            user: {
              id: session.user_id,
              email: session.email,
              full_name: session.full_name,
              phone: session.phone,
              is_super_admin: isSuperAdmin,
              role_id: roleInfo.roleId,
              role_code: isActingAsRole ? actingRoleCode : (roleInfo.isOwner ? 'OWNER' : actingRoleCode),
              real_role_code: realRoleCode,
              role_name: roleInfo.roleName,
              can_switch_role: canSwitchRole,
              is_acting_as_role: isActingAsRole,
              is_view_only: isViewOnly,
              trade_name: session.trade_name,
              legal_name: session.legal_name,
              company_id: session.company_id,
              permissions: roleInfo.permissions,
            },
          });
        }

        return jsonResponse({
          success: true,
          data: {
            user: {
              id: session.user_id,
              email: session.email,
              full_name: session.full_name,
              phone: session.phone,
              is_super_admin: isSuperAdmin,
            },
            active_context: {
              company_id: session.company_id,
              plant_id: session.plant_id ?? null,
              role_code: actingRoleCode,
              real_role_code: realRoleCode,
              can_switch_role: canSwitchRole,
              is_acting_as_role: isActingAsRole,
              is_view_only: isViewOnly,
            },
            companies: companiesResult.results || [],
            permissions: roleInfo.permissions,
            onboarding_status: session.onboarding_status || 'COMPLETED',
            csrf_token: session.csrf_token,
          },
        });
      }

      // POST /api/v1/auth/logout and POST /api/auth/logout.php
      if ((path === '/api/v1/auth/logout' || path === '/api/auth/logout.php') && request.method === 'POST') {
        const sid = getCookie(request, SESSION_COOKIE);
        if (sid) {
          await env.DB.prepare('DELETE FROM sessions WHERE id = ?').bind(sid).run();
        }
        return jsonResponse(
          { success: true, data: { logged_out: true } },
          200,
          { 'Set-Cookie': `${SESSION_COOKIE}=; Path=/; HttpOnly; SameSite=Lax; Max-Age=0` }
        );
      }

      // Protected API routes (require valid session)
      const sid = getCookie(request, SESSION_COOKIE);
      if (!sid) {
        return jsonResponse(
          { success: false, error: { code: 'UNAUTHENTICATED', message: 'Authentication is required.' } },
          401
        );
      }
      const activeSession = await env.DB.prepare(
        `SELECT s.user_id, s.company_id, s.plant_id, s.role_code, u.is_super_admin,
                COALESCE(ucr.role_code, s.role_code) AS real_role_code
         FROM sessions s
         JOIN users u ON u.id = s.user_id
         LEFT JOIN user_company_roles ucr ON ucr.user_id = s.user_id AND ucr.company_id = s.company_id AND ucr.is_active = 1
         WHERE s.id = ? AND s.expires_at > datetime('now') LIMIT 1`
      )
        .bind(sid)
        .first<{
          user_id: number;
          company_id: number;
          plant_id: number | null;
          role_code: string;
          is_super_admin: number;
          real_role_code: string;
        }>();

      if (!activeSession) {
        return jsonResponse(
          { success: false, error: { code: 'UNAUTHENTICATED', message: 'Authentication is required.' } },
          401
        );
      }

      const isSuperAdmin = Boolean(activeSession.is_super_admin);
      const realRoleCode = String(activeSession.real_role_code || activeSession.role_code || 'OWNER').toUpperCase();
      const actingRoleCode = String(activeSession.role_code || realRoleCode).toUpperCase();
      const isActingAsRole = actingRoleCode !== realRoleCode;
      const isViewOnly = !isSuperAdmin && realRoleCode === 'OWNER' && isActingAsRole;

      const sessionCtx: SessionContext = {
        userId: activeSession.user_id,
        companyId: activeSession.company_id,
        plantId: activeSession.plant_id ?? null,
        roleCode: actingRoleCode,
        realRoleCode,
        isSuperAdmin,
        isViewOnly,
      };

      // POST /api/v1/auth/act-as-role (Super Admin & Plant Owner only)
      if ((path === '/api/v1/auth/act-as-role' || path === '/api/auth/act-as-role.php') && request.method === 'POST') {
        if (!isSuperAdmin && realRoleCode !== 'OWNER') {
          return jsonResponse(
            { success: false, error: { code: 'FORBIDDEN', message: 'Only Super Admin or Plant Owner can switch roles.' } },
            403
          );
        }
        const b = (await request.json().catch(() => ({}))) as Record<string, unknown>;
        const target = String(b.role_code || '').trim().toUpperCase();
        const nextRole = !target || target === 'RESET' ? realRoleCode : target;
        await env.DB.prepare('UPDATE sessions SET role_code = ? WHERE id = ?').bind(nextRole, sid).run();
        return jsonResponse({
          success: true,
          data: {
            role_code: nextRole,
            real_role_code: realRoleCode,
            is_acting_as_role: nextRole !== realRoleCode,
            is_view_only: !isSuperAdmin && realRoleCode === 'OWNER' && nextRole !== realRoleCode,
          },
        });
      }

      // View-Only Guard: Plant Owner acting as another role cannot edit/create/delete data
      if (isViewOnly && request.method !== 'GET' && request.method !== 'HEAD') {
        return jsonResponse(
          {
            success: false,
            error: {
              code: 'VIEW_ONLY_IMPERSONATION',
              message: 'View-only preview: Plant Owner cannot edit or create data while acting as another role.',
            },
          },
          403
        );
      }

      const isOwnerOrSuperAdmin = isSuperAdmin || (realRoleCode === 'OWNER' && !isViewOnly);
      const reqMethod = request.method.toUpperCase();

      // Anti-Fraud Lock: Staff roles cannot edit (PUT/PATCH) or delete (DELETE) entered records
      // (Only Weighbridge 2nd-weight completion on non-COMPLETED slips is permitted for Weighbridge Op)
      const isWeighbridge2ndWeight =
        (path === '/api/weighbridge/dispatch.php' || path === '/api/weighbridge/inward.php') && reqMethod === 'PUT';

      if (!isOwnerOrSuperAdmin && (reqMethod === 'PUT' || reqMethod === 'PATCH' || reqMethod === 'DELETE') && !isWeighbridge2ndWeight) {
        await env.DB.prepare(
          "INSERT INTO audit_logs (company_id, user_name, role_name, module_name, action_type, summary) VALUES (?, ?, ?, 'security', 'TAMPER_BLOCKED', ?)"
        )
          .bind(sessionCtx.companyId, `User #${sessionCtx.userId}`, realRoleCode, `Blocked ${reqMethod} attempt on ${path}`)
          .run()
          .catch(() => null);
        return jsonResponse(
          {
            success: false,
            error: {
              code: 'ANTI_FRAUD_LOCK',
              message: 'Anti-fraud control: Entered records are locked. Only Plant Owner or Super Admin can edit or delete data.',
            },
          },
          403
        );
      }

      // Transparency Audit Trail: Log all Owner / Super Admin edits and deletions
      if (isOwnerOrSuperAdmin && (reqMethod === 'PUT' || reqMethod === 'PATCH' || reqMethod === 'DELETE')) {
        await env.DB.prepare(
          "INSERT INTO audit_logs (company_id, user_name, role_name, module_name, action_type, summary) VALUES (?, ?, ?, 'audit', ?, ?)"
        )
          .bind(
            sessionCtx.companyId,
            isSuperAdmin ? 'Super Admin' : 'Plant Owner',
            isSuperAdmin ? 'Super Admin' : 'Company Owner',
            reqMethod === 'DELETE' ? 'RECORD_DELETE' : 'RECORD_EDIT',
            `${reqMethod} executed on ${path}`
          )
          .run()
          .catch(() => null);
      }

      // Server-side RBAC enforcement (Super Admin can edit any data even when previewing a role)
      const roleInfo = await getRoleAndPermissions(env.DB, sessionCtx.companyId, sessionCtx.roleCode, isSuperAdmin);
      if (!roleInfo.isOwner && !isSuperAdmin) {
        let mod: string | null = null;
        if (
          path === '/api/settings/roles.php' ||
          path === '/api/settings/permissions.php' ||
          path === '/api/settings/business.php' ||
          path.startsWith('/api/v1/users') ||
          path.startsWith('/api/v1/roles') ||
          path.startsWith('/api/v1/companies') ||
          path.startsWith('/api/v1/plants') ||
          path.startsWith('/api/v1/admin/')
        ) {
          mod = 'settings';
        } else if (path.startsWith('/api/weighbridge/') && request.method !== 'GET') {
          mod = 'weighbridge';
        } else if (path.startsWith('/api/invoicing/') || path.startsWith('/api/v1/invoices')) {
          mod = 'invoicing';
        } else if (path.startsWith('/api/accounts/') || path.startsWith('/api/finance/') || path.startsWith('/api/commercial/')) {
          mod = 'accounts';
        } else if (path.startsWith('/api/production/') || path.startsWith('/api/quarry/')) {
          mod = 'production';
        } else if (path.startsWith('/api/inventory/') || path.startsWith('/api/v1/stock-adjustments')) {
          mod = 'inventory';
        } else if (path.startsWith('/api/diesel/') || path.startsWith('/api/spares/') || path.startsWith('/api/machinery/')) {
          mod = 'diesel_spares';
        } else if (path.startsWith('/api/reports/') || path.startsWith('/api/analytics/')) {
          mod = 'reports';
        }

        if (mod) {
          const p = roleInfo.permissions[mod];
          const m = request.method.toUpperCase();
          const allowed =
            m === 'GET' ? Boolean(p?.view) :
            m === 'POST' ? Boolean(p?.create) :
            m === 'PUT' || m === 'PATCH' ? Boolean(p?.edit) :
            m === 'DELETE' ? Boolean(p?.delete) : false;
          if (!allowed) {
            return jsonResponse(
              { success: false, error: { code: 'FORBIDDEN', message: `Access denied for ${mod} (${m}).` } },
              403
            );
          }
        }
      }

      const dashRes = await handleDashboardRoutes(path, request, env.DB, sessionCtx, jsonResponse);
      if (dashRes) return dashRes;

      const analyticsRes = await handleAnalyticsReportsRoutes(path, url, request, env.DB, sessionCtx, jsonResponse);
      if (analyticsRes) return analyticsRes;

      const mastersRes = await handleMastersRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse, isOwnerOrSuperAdmin);
      if (mastersRes) return mastersRes;

      const opsRes = await handleOperationsRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse, isOwnerOrSuperAdmin);
      if (opsRes) return opsRes;

      const invProdRes = await handleInventoryProductionRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (invProdRes) return invProdRes;

      const invRes = await handleInvoicingRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (invRes) return invRes;

      const hrRes = await handleHrQuarryRoyaltyRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (hrRes) return hrRes;

      const finRes = await handleFinanceCommercialRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (finRes) return finRes;

      const v1Res = await handleV1CompatRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse, isSuperAdmin);
      if (v1Res) return v1Res;

      const remRes = await handleRemainingRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse, isSuperAdmin);
      if (remRes) return remRes;

      return jsonResponse(
        { success: false, error: { code: 'NOT_FOUND', message: `Endpoint ${path} not yet migrated to Worker.` } },
        404
      );
    }

    if (url.pathname === '/' || url.pathname === '/SBM') {
      return Response.redirect(new URL('/SBM/', url.origin).toString(), 302);
    }

    const assetPath = url.pathname.replace(/^\/SBM(?=\/|$)/i, '') || '/';
    const assetUrl = new URL(url.toString());
    assetUrl.pathname = assetPath;
    return env.ASSETS.fetch(new Request(assetUrl.toString(), request));
  },
};
