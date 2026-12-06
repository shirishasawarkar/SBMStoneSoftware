import { API_BASE_URL, type ApiEnvelope } from '../config/api';
import { enqueueOfflineMutation } from './offlineSync';

export interface ApiClientContext {
  csrfToken?: string;
  companyId?: string | number;
  plantId?: string | number;
}

export interface ApiRequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  body?: unknown;
  idempotencyKey?: string;
  headers?: Record<string, string>;
  signal?: AbortSignal;
  skipOfflineQueue?: boolean;
}

export class ApiClientError extends Error {
  constructor(
    public readonly status: number,
    public readonly code: string,
    message: string,
    public readonly details?: Record<string, unknown>
  ) {
    super(message);
    this.name = 'ApiClientError';
  }
}

export class ApiClient {
  private context: ApiClientContext = {};

  constructor(private readonly baseUrl: string = API_BASE_URL) {}

  setContext(next: Partial<ApiClientContext>): void {
    this.context = { ...this.context, ...next };
  }

  getContext(): ApiClientContext {
    return { ...this.context };
  }

  async request<T>(path: string, options: ApiRequestOptions = {}): Promise<ApiEnvelope<T>> {
    const method = options.method ?? 'GET';
    const cleanBase = this.baseUrl.replace(/\/$/, '');
    let normalizedPath = path.startsWith('/') ? path : `/${path}`;
    if (cleanBase.endsWith('/v1') && normalizedPath.startsWith('/v1/')) {
      normalizedPath = normalizedPath.slice(3);
    }
    const url = `${cleanBase}${normalizedPath}`;

    const headers: Record<string, string> = {
      Accept: 'application/json',
      ...(options.headers ?? {}),
    };

    if (options.body !== undefined) {
      headers['Content-Type'] = 'application/json';
    }
    if (this.context.csrfToken && method !== 'GET') {
      headers['X-CSRF-Token'] = this.context.csrfToken;
    }
    if (this.context.companyId !== undefined) {
      headers['X-Company-Id'] = String(this.context.companyId);
    }
    if (this.context.plantId !== undefined) {
      headers['X-Plant-Id'] = String(this.context.plantId);
    }
    if (options.idempotencyKey) {
      headers['Idempotency-Key'] = options.idempotencyKey;
    }

    const isMutation = method !== 'GET';
    const canQueueOffline = isMutation && !options.skipOfflineQueue && typeof window !== 'undefined';

    if (canQueueOffline && typeof navigator !== 'undefined' && navigator.onLine === false) {
      const queued = enqueueOfflineMutation(path, options);
      return {
        success: true,
        data: { queuedOffline: true, offlineId: queued.id } as T,
      };
    }

    let response: Response;
    try {
      response = await fetch(url, {
        method,
        credentials: 'include',
        headers,
        body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
        signal: options.signal,
      });
    } catch (error) {
      if (canQueueOffline) {
        const queued = enqueueOfflineMutation(path, options);
        return {
          success: true,
          data: { queuedOffline: true, offlineId: queued.id } as T,
        };
      }
      throw error;
    }

    const payload = (await response.json()) as ApiEnvelope<T>;
    if (!response.ok || !payload.success) {
      throw new ApiClientError(
        response.status,
        payload.error?.code ?? 'HTTP_ERROR',
        payload.error?.message ?? `Request failed with status ${response.status}`,
        payload.error?.details
      );
    }

    return payload;
  }

  get<T>(path: string, options: Omit<ApiRequestOptions, 'method' | 'body'> = {}): Promise<ApiEnvelope<T>> {
    return this.request<T>(path, { ...options, method: 'GET' });
  }

  post<T>(
    path: string,
    body?: unknown,
    options: Omit<ApiRequestOptions, 'method' | 'body'> = {}
  ): Promise<ApiEnvelope<T>> {
    return this.request<T>(path, { ...options, method: 'POST', body });
  }
}

export const apiClient = new ApiClient();
