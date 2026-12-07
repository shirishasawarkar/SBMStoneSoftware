import { withBase, stripBase } from './url';

export interface ApiErrorObject {
  code?: string;
  message?: string;
  details?: Record<string, string | string[]>;
}

export interface ApiResponse<T = any> {
  success: boolean;
  data?: T;
  error?: string | ApiErrorObject;
  message?: string;
  [key: string]: any;
}

interface ApiSessionContext {
  csrfToken?: string;
  companyId?: number | string;
  plantId?: number | string;
}

const apiContext: ApiSessionContext = {};

export function setApiContext(next: ApiSessionContext): void {
  if (next.csrfToken) apiContext.csrfToken = next.csrfToken;
  if (next.companyId !== undefined && next.companyId !== null) apiContext.companyId = next.companyId;
  if (next.plantId !== undefined && next.plantId !== null) apiContext.plantId = next.plantId;
}

export function clearApiContext(): void {
  delete apiContext.csrfToken;
  delete apiContext.companyId;
  delete apiContext.plantId;
}

export function getApiErrorMessage(res: ApiResponse, fallback = 'Request failed.'): string {
  if (!res || res.success) return '';
  if (typeof res.error === 'string' && res.error.trim() !== '') {
    return res.error;
  }
  if (res.error && typeof res.error === 'object') {
    const details = res.error.details;
    if (details && typeof details === 'object') {
      const firstVal = Object.values(details)[0];
      if (Array.isArray(firstVal) && firstVal[0]) return String(firstVal[0]);
      if (typeof firstVal === 'string' && firstVal.trim() !== '') return firstVal;
    }
    if (res.error.message) return res.error.message;
  }
  return res.message || fallback;
}

function getApiPrefix(): string {
  const envBase = (import.meta.env.PUBLIC_API_BASE_URL || '').trim().replace(/\/+$/, '');
  if (envBase.startsWith('http://') || envBase.startsWith('https://')) {
    return envBase.replace(/\/v1$/i, '');
  }
  if (typeof window !== 'undefined' && /^\/sbm(\/|$)/i.test(window.location.pathname)) {
    return '/SBM/api';
  }
  return '/api';
}

async function ensureCsrfContext(): Promise<void> {
  if (apiContext.csrfToken) return;
  try {
    const apiPrefix = getApiPrefix();
    const meRes = await fetch(`${apiPrefix}/v1/auth/me`, {
      method: 'GET',
      credentials: 'include',
      headers: { Accept: 'application/json' },
    });
    if (meRes.ok) {
      const json = await meRes.json();
      const payload = json?.data;
      if (payload) {
        setApiContext({
          csrfToken: payload.csrf_token,
          companyId: payload.active_context?.company_id ?? undefined,
          plantId: payload.active_context?.plant_id ?? undefined,
        });
        return;
      }
    }
    const csrfRes = await fetch(`${apiPrefix}/v1/auth/csrf`, {
      method: 'GET',
      credentials: 'include',
      headers: { Accept: 'application/json' },
    });
    if (csrfRes.ok) {
      const json = await csrfRes.json();
      if (json?.data?.csrf_token) {
        setApiContext({ csrfToken: json.data.csrf_token });
      }
    }
  } catch {
    // Ignore network failures here; the main request will report the error.
  }
}

/**
 * Fetch wrapper for SBM Stone Crusher ERP API.
 * Always sends session cookies (`credentials: 'include'`), CSRF & tenant context headers,
 * and redirects to /login on 401 for protected pages.
 */
export async function apiFetch<T = any>(
  path: string,
  options: RequestInit = {}
): Promise<ApiResponse<T>> {
  const apiPrefix = getApiPrefix();
  const url = path.startsWith('/api') ? (apiPrefix === '/SBM/api' ? `/SBM${path}` : path) : `${apiPrefix}${path.startsWith('/') ? path : `/${path}`}`;
  const method = (options.method || 'GET').toUpperCase();

  const isPublicAuth = url.endsWith('/auth/login') || url.endsWith('/auth/register');
  if (method !== 'GET' && method !== 'HEAD' && !isPublicAuth) {
    await ensureCsrfContext();
  }

  const headers = new Headers(options.headers || {});
  const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;
  if (!isFormData && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json');
  }
  if (!headers.has('Accept')) {
    headers.set('Accept', 'application/json');
  }
  if (apiContext.csrfToken && method !== 'GET' && method !== 'HEAD' && !headers.has('X-CSRF-Token')) {
    headers.set('X-CSRF-Token', apiContext.csrfToken);
  }
  if (apiContext.companyId !== undefined && !headers.has('X-Company-Id')) {
    headers.set('X-Company-Id', String(apiContext.companyId));
  }
  if (apiContext.plantId !== undefined && !headers.has('X-Plant-Id')) {
    headers.set('X-Plant-Id', String(apiContext.plantId));
  }

  const response = await fetch(url, {
    ...options,
    headers,
    credentials: 'include',
  });

  if (response.status === 401 && typeof window !== 'undefined') {
    const currentPath = stripBase(window.location.pathname);
    if (currentPath !== '/login' && currentPath !== '/register') {
      window.location.href = withBase('/login');
    }
  }

  const text = await response.text();
  let data: ApiResponse<T>;
  try {
    data = text ? JSON.parse(text) : { success: response.ok };
  } catch {
    data = {
      success: false,
      error: `Unexpected server response (${response.status})`,
    };
  }

  if (data.success && data.data && typeof data.data === 'object') {
    const d = data.data as Record<string, any>;
    if (d.csrf_token || d.active_context) {
      setApiContext({
        csrfToken: d.csrf_token,
        companyId: d.active_context?.company_id ?? undefined,
        plantId: d.active_context?.plant_id ?? undefined,
      });
    }
  }

  if (!response.ok && !data.error) {
    data.error = `Request failed with status ${response.status}`;
  }

  return data;
}
