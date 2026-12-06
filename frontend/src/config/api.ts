import { withBase } from '../lib/url';

export const API_BASE_URL: string =
  import.meta.env.PUBLIC_API_BASE_URL || withBase('/api/v1');

export interface ApiEnvelope<T> {
  success: boolean;
  data?: T;
  error?: {
    code: string;
    message: string;
    details?: Record<string, unknown>;
  };
  meta?: {
    request_id: string;
    timestamp: string;
  };
}
