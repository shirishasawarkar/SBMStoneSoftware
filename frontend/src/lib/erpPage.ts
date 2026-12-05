import { apiClient, ApiClientError } from './apiClient';
import { isCurrentRouteBlocked } from './authSession';
import { showSnackbar } from './islands/Snackbar';

export function onSessionReady(callback: () => void | Promise<void>): void {
  const run = (): void => {
    if (isCurrentRouteBlocked()) return;
    void callback();
  };
  window.addEventListener('sbm:session-ready', run);
  window.addEventListener('sbm:context-changed', run);
}

/**
 * Formats numbers cleanly with Indian grouping and no trailing .000 noise.
 */
export function formatNumber(val: unknown, maxDecimals: number = 3, minDecimals: number = 0): string {
  if (val === null || val === undefined || val === '') return '0';
  const raw = typeof val === 'string' ? val.trim() : String(val);
  const num = Number(raw);
  if (!Number.isFinite(num)) return raw || '0';
  return num.toLocaleString('en-IN', {
    minimumFractionDigits: minDecimals,
    maximumFractionDigits: maxDecimals,
  });
}

export function formatQty(val: unknown, unit: string = 'MT'): string {
  return `${formatNumber(val, 2, 0)} ${unit}`.trim();
}

export function formatWeightKg(val: unknown): string {
  return `${formatNumber(val, 0, 0)} kg`;
}

export function formatPaise(paise: unknown): string {
  const num = Number(paise ?? 0);
  if (!Number.isFinite(num)) return '₹0.00';
  const rupees = num / 100;
  const hasCents = Math.abs(Math.round(num) % 100) !== 0;
  return `₹${rupees.toLocaleString('en-IN', {
    minimumFractionDigits: hasCents ? 2 : 0,
    maximumFractionDigits: 2,
  })}`;
}

export function renderTableRows(
  tbody: HTMLElement,
  rows: Record<string, unknown>[],
  columns: { key: string; numeric?: boolean; format?: (val: unknown, row: Record<string, unknown>) => string }[],
  emptyMessage: string = 'No records found.'
): void {
  tbody.innerHTML = '';

  if (rows.length === 0) {
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = columns.length;
    td.className = 'md-table__empty';
    td.textContent = emptyMessage;
    tr.appendChild(td);
    tbody.appendChild(tr);
    return;
  }

  for (const row of rows) {
    const tr = document.createElement('tr');
    for (const col of columns) {
      const td = document.createElement('td');
      const isAutoNum =
        col.numeric ||
        col.key.endsWith('_paise') ||
        col.key.endsWith('_kg') ||
        col.key.endsWith('_qty') ||
        col.key.endsWith('_mt') ||
        col.key.endsWith('_percent');
      if (isAutoNum) td.className = 'md-table__num tabular-nums';

      const val = row[col.key];
      if (col.format) {
        td.textContent = col.format(val, row);
      } else if (val === null || val === undefined || val === '') {
        td.textContent = '—';
      } else if (col.key.endsWith('_paise')) {
        td.textContent = formatPaise(val);
      } else if (col.key.endsWith('_kg')) {
        td.textContent = formatNumber(val, 0, 0);
      } else if (isAutoNum && Number.isFinite(Number(val))) {
        td.textContent = formatNumber(val, 2, 0);
      } else {
        td.textContent = String(val);
      }
      tr.appendChild(td);
    }
    tbody.appendChild(tr);
  }
}

export function toPaise(rupeesStr: string): number {
  const clean = rupeesStr.trim();
  if (!/^-?\d+(?:\.\d{1,2})?$/.test(clean)) {
    return NaN;
  }
  const negative = clean.startsWith('-');
  const abs = negative ? clean.slice(1) : clean;
  const [whole, frac = ''] = abs.split('.');
  const padded = (frac + '00').slice(0, 2);
  const paise = Number.parseInt(whole, 10) * 100 + Number.parseInt(padded, 10);
  return negative ? -paise : paise;
}

export function makeIdempotencyKey(prefix: string): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return `${prefix}_${crypto.randomUUID()}`;
  }
  return `${prefix}_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

export async function submitApiForm<T>(
  method: 'POST' | 'PUT' | 'PATCH',
  path: string,
  payload: unknown,
  successMessage: string,
  idempotentPrefix?: string
): Promise<T | null> {
  try {
    const res = await apiClient.request<T>(path, {
      method,
      body: payload,
      idempotencyKey: idempotentPrefix ? makeIdempotencyKey(idempotentPrefix) : undefined,
    });
    showSnackbar(successMessage, 'success');
    return res.data ?? null;
  } catch (err) {
    const msg = err instanceof ApiClientError ? err.message : String(err);
    showSnackbar(msg, 'error');
    return null;
  }
}
