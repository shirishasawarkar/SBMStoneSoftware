import { apiClient, ApiClientError } from './apiClient';
import { showSnackbar } from './islands/Snackbar';

export function onSessionReady(callback: () => void | Promise<void>): void {
  const run = (): void => {
    void callback();
  };
  window.addEventListener('sbm:session-ready', run);
  window.addEventListener('sbm:context-changed', run);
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
      if (col.numeric) td.className = 'md-table__num tabular-nums';
      const val = row[col.key];
      td.textContent = col.format ? col.format(val, row) : val === null || val === undefined || val === '' ? '—' : String(val);
      tr.appendChild(td);
    }
    tbody.appendChild(tr);
  }
}

export function formatPaise(paise: unknown): string {
  const num = Number(paise ?? 0);
  if (Number.isNaN(num)) return '₹0.00';
  return `₹${(num / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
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
