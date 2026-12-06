import type { ApiClient, ApiRequestOptions } from './apiClient';

export interface OfflineMutationItem {
  id: string;
  path: string;
  method: 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  body?: unknown;
  idempotencyKey: string;
  createdAt: string;
  label?: string;
}

export interface SyncResult {
  synced: number;
  failed: number;
  remaining: number;
}

const STORAGE_KEY = 'sbm_offline_sync_queue_v1';
const LAST_AUTO_SYNC_KEY = 'sbm_super_admin_last_auto_sync_v1';
export const AUTO_SYNC_INTERVAL_MS = 8 * 60 * 60 * 1000; // 8 hours

function isBrowser(): boolean {
  return typeof window !== 'undefined' && typeof window.localStorage !== 'undefined';
}

function emitQueueChanged(): void {
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('sbm:offline-queue-changed', {
      detail: { count: getPendingMutations().length },
    }));
  }
}

export function getPendingMutations(): OfflineMutationItem[] {
  if (!isBrowser()) return [];
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (!raw) return [];
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
}

export function enqueueOfflineMutation(
  path: string,
  options: ApiRequestOptions,
  label?: string
): OfflineMutationItem {
  const method = (options.method ?? 'POST') as OfflineMutationItem['method'];
  const item: OfflineMutationItem = {
    id: `offline_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`,
    path,
    method,
    body: options.body,
    idempotencyKey:
      options.idempotencyKey ??
      `idem_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`,
    createdAt: new Date().toISOString(),
    label: label ?? `${method} ${path}`,
  };

  if (isBrowser()) {
    const queue = getPendingMutations();
    queue.push(item);
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(queue));
    emitQueueChanged();
  }

  return item;
}

export function removePendingMutation(id: string): void {
  if (!isBrowser()) return;
  const next = getPendingMutations().filter((item) => item.id !== id);
  window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
  emitQueueChanged();
}

export function clearPendingMutations(): void {
  if (!isBrowser()) return;
  window.localStorage.removeItem(STORAGE_KEY);
  emitQueueChanged();
}

export async function syncPendingMutations(client: ApiClient): Promise<SyncResult> {
  const queue = getPendingMutations();
  let synced = 0;
  let failed = 0;

  for (const item of queue) {
    try {
      await client.request(item.path, {
        method: item.method,
        body: item.body,
        idempotencyKey: item.idempotencyKey,
        skipOfflineQueue: true,
      });
      removePendingMutation(item.id);
      synced += 1;
    } catch {
      failed += 1;
    }
  }

  return {
    synced,
    failed,
    remaining: getPendingMutations().length,
  };
}

export function getLastAutoSyncAt(): number | null {
  if (!isBrowser()) return null;
  const raw = window.localStorage.getItem(LAST_AUTO_SYNC_KEY);
  if (!raw) return null;
  const num = Number(raw);
  return Number.isFinite(num) ? num : null;
}

export function setLastAutoSyncAt(timestampMs: number = Date.now()): void {
  if (!isBrowser()) return;
  window.localStorage.setItem(LAST_AUTO_SYNC_KEY, String(timestampMs));
}

export function isAutoSyncDue(nowMs: number = Date.now()): boolean {
  const last = getLastAutoSyncAt();
  if (last === null) return true;
  return nowMs - last >= AUTO_SYNC_INTERVAL_MS;
}
