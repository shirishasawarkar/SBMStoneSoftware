import { handleDashboardRoutes } from './routes/dashboard';
import { handleMastersRoutes } from './routes/masters';
import { handleOperationsRoutes } from './routes/operations';
import { handleInventoryProductionRoutes } from './routes/inventory_production';
import { handleInvoicingRoutes } from './routes/invoicing';
import { handleHrQuarryRoyaltyRoutes } from './routes/hr_quarry_royalty';
import { handleFinanceCommercialRoutes } from './routes/finance_commercial';
import { handleRemainingRoutes } from './routes/remaining';

export interface Env {
  DB: D1Database;
  ASSETS: Fetcher;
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
  return false;
}

export default {
  async fetch(request: Request, env: Env): Promise<Response> {
    const url = new URL(request.url);
    const path = url.pathname.replace(/^\/SBM(?=\/)/i, '');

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
                  c.is_active, ucr.role_code, ucr.role_name, ucr.all_plants,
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

        const cookie = `${SESSION_COOKIE}=${sessionId}; Path=/; HttpOnly; SameSite=Lax; Secure; Max-Age=604800`;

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
              permissions: ['*'],
              onboarding_status: firstCompany.onboarding_status || 'COMPLETED',
              csrf_token: csrfToken,
            },
          },
          200,
          { 'Set-Cookie': cookie }
        );
      }

      // GET /api/v1/auth/me
      if (path === '/api/v1/auth/me' && request.method === 'GET') {
        const sid = getCookie(request, SESSION_COOKIE);
        if (!sid) {
          return jsonResponse(
            { success: false, error: { code: 'UNAUTHENTICATED', message: 'Authentication is required.' } },
            401
          );
        }

        const session = await env.DB.prepare(
          `SELECT s.id, s.user_id, s.company_id, s.plant_id, s.role_code, s.csrf_token, s.expires_at,
                  u.email, u.phone, u.full_name, u.is_super_admin
           FROM sessions s
           JOIN users u ON u.id = s.user_id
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

        return jsonResponse({
          success: true,
          data: {
            user: {
              id: session.user_id,
              email: session.email,
              full_name: session.full_name,
              phone: session.phone,
              is_super_admin: Boolean(session.is_super_admin),
            },
            active_context: {
              company_id: session.company_id,
              plant_id: session.plant_id ?? null,
              role_code: session.role_code,
            },
            onboarding_status: session.onboarding_status || 'COMPLETED',
            csrf_token: session.csrf_token,
          },
        });
      }

      // POST /api/v1/auth/logout
      if (path === '/api/v1/auth/logout' && request.method === 'POST') {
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
        "SELECT company_id FROM sessions WHERE id = ? AND expires_at > datetime('now') LIMIT 1"
      )
        .bind(sid)
        .first<{ company_id: number }>();

      if (!activeSession) {
        return jsonResponse(
          { success: false, error: { code: 'UNAUTHENTICATED', message: 'Authentication is required.' } },
          401
        );
      }

      const dashRes = await handleDashboardRoutes(path, request, env.DB, activeSession.company_id, jsonResponse);
      if (dashRes) return dashRes;

      const mastersRes = await handleMastersRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (mastersRes) return mastersRes;

      const opsRes = await handleOperationsRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (opsRes) return opsRes;

      const invProdRes = await handleInventoryProductionRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (invProdRes) return invProdRes;

      const invRes = await handleInvoicingRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (invRes) return invRes;

      const hrRes = await handleHrQuarryRoyaltyRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (hrRes) return hrRes;

      const finRes = await handleFinanceCommercialRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (finRes) return finRes;

      const remRes = await handleRemainingRoutes(path, url, request, env.DB, activeSession.company_id, jsonResponse);
      if (remRes) return remRes;

      return jsonResponse(
        { success: false, error: { code: 'NOT_FOUND', message: `Endpoint ${path} not yet migrated to Worker.` } },
        404
      );
    }

    return env.ASSETS.fetch(request);
  },
};
