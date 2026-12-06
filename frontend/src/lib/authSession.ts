import { apiClient, ApiClientError } from './apiClient';
import { showSnackbar } from './islands/Snackbar';
import { closeModal } from './islands/ModalDialog';
import { findNavItemByPath } from './navigation';
import { stripBase, withBase } from './url';

export interface PlantSummary {
  id: number;
  company_id: number;
  code: string;
  name: string;
  state_code: string | null;
  weighbridge_unit: string;
}

export interface CompanySummary {
  id: number;
  code: string;
  legal_name: string;
  trade_name: string;
  base_currency: string;
  tenant_status: string;
  role_code: string;
  role_name: string;
  plants: PlantSummary[];
}

export interface AuthSessionPayload {
  user: {
    id: number;
    email: string;
    full_name: string;
    phone: string | null;
    is_super_admin: boolean;
  };
  active_context: {
    company_id: number | null;
    plant_id: number | null;
    role_code: string | null;
  };
  companies: CompanySummary[];
  permissions: string[];
  csrf_token: string;
}

export interface RoleLevelMeta {
  level: number;
  short: string;
  label: string;
  scopeSummary: string;
}

const ROLE_META_MAP: Record<string, RoleLevelMeta> = {
  SUPER_ADMIN: {
    level: 1,
    short: 'L1 · Super Admin',
    label: 'System Super Admin',
    scopeSummary: 'Unrestricted authority across all modules & role templates',
  },
  OWNER: {
    level: 2,
    short: 'L2 · Owner',
    label: 'Crusher Business Owner',
    scopeSummary: 'Full operational, financial, GST, compliance & team power',
  },
  PLANT_MANAGER: {
    level: 3,
    short: 'L3 · Manager',
    label: 'Plant Manager',
    scopeSummary: 'Crusher production, dispatches, stock approvals & maintenance',
  },
  ACCOUNTANT: {
    level: 4,
    short: 'L4 · Accountant',
    label: 'Accounts & GST Officer',
    scopeSummary: 'Invoices, credit notes, receipts, advances & financial statements',
  },
  WEIGHBRIDGE_OPERATOR: {
    level: 5,
    short: 'L5 · Weighbridge',
    label: 'Weighbridge Operator',
    scopeSummary: 'Truck weighing, tare/gross capture, dispatches & delivery tracking',
  },
  HR_ADMIN: {
    level: 6,
    short: 'L6 · HR & Permits',
    label: 'HR & Compliance Officer',
    scopeSummary: 'Workforce attendance, payroll drafts & environmental compliance',
  },
  VIEWER: {
    level: 7,
    short: 'L7 · Viewer',
    label: 'Read-Only Auditor',
    scopeSummary: 'Inspection-only access with zero create, edit, or delete powers',
  },
};

let currentSession: AuthSessionPayload | null = null;
let currentRouteBlocked = false;

export function getCachedSession(): AuthSessionPayload | null {
  return currentSession;
}

export function isCurrentRouteBlocked(): boolean {
  return currentRouteBlocked;
}

export function getRoleDisplayMeta(roleCode: string | null | undefined, isSuperAdmin: boolean): RoleLevelMeta {
  if (isSuperAdmin || roleCode === 'SUPER_ADMIN') {
    return ROLE_META_MAP.SUPER_ADMIN;
  }
  const key = (roleCode ?? '').toUpperCase();
  return (
    ROLE_META_MAP[key] ?? {
      level: 8,
      short: key || 'User',
      label: key || 'Standard User',
      scopeSummary: 'Custom role permission set',
    }
  );
}

export function hasPermission(perm: string, session: AuthSessionPayload | null = currentSession): boolean {
  if (!session) return false;
  if (session.user.is_super_admin) return true;
  return session.permissions.includes(perm);
}

export function hasAnyPermission(perms: string[] | undefined, session: AuthSessionPayload | null = currentSession): boolean {
  if (!perms || perms.length === 0) return true;
  if (!session) return false;
  if (session.user.is_super_admin) return true;
  return perms.some((p) => session.permissions.includes(p));
}

export async function initAuthSession(requireAuth: boolean = true): Promise<AuthSessionPayload | null> {
  try {
    const res = await apiClient.get<AuthSessionPayload>('/auth/me');
    const session = res.data ?? null;
    if (!session) {
      if (requireAuth) window.location.href = withBase('/login');
      return null;
    }

    currentSession = session;
    apiClient.setContext({
      csrfToken: session.csrf_token,
      companyId: session.active_context.company_id ?? undefined,
      plantId: session.active_context.plant_id ?? undefined,
    });

    renderShellContext(session);
    applyRoleWiseNavigation(session);
    applyRouteRoleGuard(session);
    bindContextControls(session);
    window.dispatchEvent(new CustomEvent('sbm:session-ready', { detail: session }));
    return session;
  } catch (err) {
    if (err instanceof ApiClientError && err.status === 401) {
      if (requireAuth) {
        window.location.href = withBase('/login');
      }
      return null;
    }
    return null;
  }
}

function renderShellContext(session: AuthSessionPayload): void {
  const userNameEl = document.getElementById('shell-user-name');
  const userRoleEl = document.getElementById('shell-user-role');
  const logoutBtn = document.getElementById('logout-btn');

  const meta = getRoleDisplayMeta(session.active_context.role_code, session.user.is_super_admin);

  if (userNameEl) userNameEl.textContent = session.user.full_name;
  if (userRoleEl) userRoleEl.textContent = meta.label;

  const avatarEl = document.getElementById('shell-user-avatar');
  if (avatarEl) {
    const parts = session.user.full_name.trim().split(/\s+/);
    avatarEl.textContent = parts.slice(0, 2).map((p) => p[0]?.toUpperCase() ?? '').join('') || 'U';
  }
  if (logoutBtn) logoutBtn.hidden = false;
}

function applyRoleWiseNavigation(session: AuthSessionPayload): void {
  const parsePerms = (raw: string | null): string[] =>
    (raw ?? '')
      .split(',')
      .map((s) => s.trim())
      .filter(Boolean);

  document.querySelectorAll<HTMLElement>('.nav-link[data-view-perms]').forEach((el) => {
    const perms = parsePerms(el.getAttribute('data-view-perms'));
    const allowed = hasAnyPermission(perms, session);
    const li = el.closest('li');
    if (li) {
      li.dataset.roleHidden = allowed ? '0' : '1';
      li.hidden = !allowed;
    } else {
      el.hidden = !allowed;
    }
  });

  document.querySelectorAll<HTMLElement>('.nav-group').forEach((group) => {
    const visibleItems = group.querySelectorAll('li:not([hidden])').length;
    group.hidden = visibleItems === 0;
  });

  document.querySelectorAll<HTMLElement>('.rail-item[data-view-perms], .bottom-nav__item[data-view-perms]').forEach((el) => {
    const perms = parsePerms(el.getAttribute('data-view-perms'));
    el.hidden = !hasAnyPermission(perms, session);
  });
}

function applyRouteRoleGuard(session: AuthSessionPayload): void {
  currentRouteBlocked = false;
  const inner = document.querySelector<HTMLElement>('#main-content .shell-main__inner');
  if (!inner) return;

  document.getElementById('role-access-guard')?.remove();
  document.getElementById('role-readonly-banner')?.remove();

  const path = stripBase(window.location.pathname);
  const navItem = findNavItemByPath(path);
  const meta = getRoleDisplayMeta(session.active_context.role_code, session.user.is_super_admin);

  // Restrict legacy multi-tenant routes unless Super Admin / Company Admin
  const legacyAdminPerms: Record<string, string[]> = {
    '/settings/companies': ['company.manage'],
    '/settings/plants': ['plant.manage'],
    '/admin/tenants': ['company.manage'],
  };
  const viewPerms = navItem?.viewPerms ?? legacyAdminPerms[path];

  if (viewPerms && viewPerms.length > 0 && !hasAnyPermission(viewPerms, session)) {
    currentRouteBlocked = true;
    Array.from(inner.children).forEach((child) => {
      if (child instanceof HTMLElement) {
        child.hidden = true;
        child.style.display = 'none';
      }
    });

    const guard = document.createElement('section');
    guard.id = 'role-access-guard';
    guard.className = 'role-guard-card';
    guard.innerHTML = `
      <span class="role-guard-chip">Restricted by Role Powers</span>
      <h2>${meta.label} cannot access "${navItem?.label ?? path}"</h2>
      <p>Your active role (<code>${session.active_context.role_code ?? 'USER'}</code>) does not hold any required view permission: <code>${viewPerms.join(', ')}</code>.</p>
      <div class="role-guard-actions">
        <a href="${withBase('/')}" class="role-guard-btn role-guard-btn--primary">Back to Dashboard</a>
        <a href="${withBase('/login?switch=1')}" class="role-guard-btn role-guard-btn--secondary">Switch Role Account</a>
      </div>
    `;
    inner.prepend(guard);
    return;
  }

  const writePerms = navItem?.writePerms;
  if (writePerms && writePerms.length > 0 && !hasAnyPermission(writePerms, session)) {
    const banner = document.createElement('div');
    banner.id = 'role-readonly-banner';
    banner.className = 'role-readonly-banner';
    banner.innerHTML = `
      <div>
        <strong>View-Only Role Power (${meta.short})</strong>
        <span>You can inspect records on this page, while creating/updating requires <code>${writePerms.join(' or ')}</code>.</span>
      </div>
      <a href="${withBase('/login?switch=1')}">Switch Role →</a>
    `;
    inner.prepend(banner);

    inner.querySelectorAll<HTMLButtonElement>('form button[type="submit"], form button:not([type]), button[data-modal-open], #inw-save-btn').forEach((btn) => {
      if (btn.closest('#role-readonly-banner')) return;
      btn.disabled = true;
      btn.setAttribute('aria-disabled', 'true');
      btn.title = `Locked: requires ${writePerms.join(' or ')}`;
    });
  }
}

function bindContextControls(session: AuthSessionPayload): void {
  const companySelect = document.getElementById('ctx-company-select') as HTMLSelectElement | null;
  const plantSelect = document.getElementById('ctx-plant-select') as HTMLSelectElement | null;
  const applyBtn = document.getElementById('ctx-apply-btn');
  const logoutBtn = document.getElementById('logout-btn');

  if (companySelect && plantSelect) {
    companySelect.innerHTML = '';
    session.companies.forEach((c) => {
      const opt = document.createElement('option');
      opt.value = String(c.id);
      opt.textContent = `${c.trade_name} (${c.code})`;
      opt.selected = Number(c.id) === Number(session.active_context.company_id);
      companySelect.appendChild(opt);
    });

    const populatePlants = (companyId: number): void => {
      plantSelect.innerHTML = '';
      const company = session.companies.find((c) => Number(c.id) === companyId);
      const plants = company?.plants ?? [];
      if (plants.length === 0) {
        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = 'No plants assigned';
        plantSelect.appendChild(emptyOpt);
        return;
      }
      plants.forEach((p) => {
        const opt = document.createElement('option');
        opt.value = String(p.id);
        opt.textContent = `${p.name} (${p.code})`;
        opt.selected = Number(p.id) === Number(session.active_context.plant_id);
        plantSelect.appendChild(opt);
      });
    };

    populatePlants(Number(companySelect.value || session.active_context.company_id || 0));
    companySelect.addEventListener('change', () => {
      populatePlants(Number(companySelect.value));
    });

    applyBtn?.addEventListener('click', async () => {
      const companyId = Number(companySelect.value);
      const plantId = plantSelect.value ? Number(plantSelect.value) : null;
      try {
        const updated = await apiClient.post<AuthSessionPayload>('/auth/switch-context', {
          company_id: companyId,
          plant_id: plantId,
        });
        if (updated.data) {
          currentSession = updated.data;
          apiClient.setContext({
            csrfToken: updated.data.csrf_token,
            companyId: updated.data.active_context.company_id ?? undefined,
            plantId: updated.data.active_context.plant_id ?? undefined,
          });
          renderShellContext(updated.data);
          applyRoleWiseNavigation(updated.data);
          applyRouteRoleGuard(updated.data);
          closeModal('context-switcher-modal');
          showSnackbar('Crusher context updated.', 'success');
          window.dispatchEvent(new CustomEvent('sbm:context-changed', { detail: updated.data }));
        }
      } catch (err) {
        const msg = err instanceof ApiClientError ? err.message : String(err);
        showSnackbar(`Context switch failed: ${msg}`, 'error');
      }
    });
  }

  logoutBtn?.addEventListener('click', async () => {
    try {
      await apiClient.post('/auth/logout', {});
    } catch {
      // Redirect to login regardless
    }
    window.location.href = withBase('/login');
  });
}

export type RoleDashboardKey =
  | 'SUPER_ADMIN'
  | 'OWNER'
  | 'PLANT_MANAGER'
  | 'ACCOUNTANT'
  | 'WEIGHBRIDGE_OPERATOR'
  | 'HR_ADMIN'
  | 'VIEWER';

export interface RoleDashboardProfile {
  key: RoleDashboardKey;
  title: string;
  subtitle: string;
  permissionBadge: string;
  canCreate: boolean;
  canEdit: boolean;
  canDelete: boolean;
  visibleSections: string[];
  defaultMetric: 'revenue' | 'production' | 'dispatches';
}

export function isSuperAdminSession(session: AuthSessionPayload | null = currentSession): boolean {
  if (!session) return false;
  return Boolean(session.user.is_super_admin || session.active_context.role_code === 'SUPER_ADMIN');
}

export function canDeleteInSession(
  permission?: string,
  session: AuthSessionPayload | null = currentSession
): boolean {
  if (!session) return false;
  if (isSuperAdminSession(session)) return true;
  if (permission && session.permissions.includes(permission)) {
    return true;
  }
  return false;
}

export function getRoleDashboardProfile(session: AuthSessionPayload | null = currentSession): RoleDashboardProfile {
  const roleCode = (session?.active_context.role_code ?? '').toUpperCase();
  const superAdmin = isSuperAdminSession(session);

  if (superAdmin) {
    return {
      key: 'SUPER_ADMIN',
      title: 'Super Admin Executive Dashboard',
      subtitle: 'Full system control: create, edit, delete, and read across all plants & modules.',
      permissionBadge: 'Level 1 · Full CRUD + Delete',
      canCreate: true,
      canEdit: true,
      canDelete: true,
      visibleSections: ['kpi-revenue', 'kpi-production', 'kpi-dispatches', 'comparison-chart', 'flow', 'operations', 'finance', 'compliance'],
      defaultMetric: 'revenue',
    };
  }

  switch (roleCode) {
    case 'OWNER':
      return {
        key: 'OWNER',
        title: 'Owner Business Dashboard',
        subtitle: 'Company-wide revenue, production, and approvals (Create & Edit; Delete restricted to Super Admin).',
        permissionBadge: 'Level 2 · Create & Edit (No Delete)',
        canCreate: true,
        canEdit: true,
        canDelete: false,
        visibleSections: ['kpi-revenue', 'kpi-production', 'kpi-dispatches', 'comparison-chart', 'flow', 'operations', 'finance', 'compliance'],
        defaultMetric: 'revenue',
      };
    case 'PLANT_MANAGER':
      return {
        key: 'PLANT_MANAGER',
        title: 'Plant Manager Operations Dashboard',
        subtitle: 'Daily crushing output, weighbridge dispatches, stock & maintenance.',
        permissionBadge: 'Level 3 · Create & Edit (No Delete)',
        canCreate: true,
        canEdit: true,
        canDelete: false,
        visibleSections: ['kpi-production', 'kpi-dispatches', 'comparison-chart', 'flow', 'operations'],
        defaultMetric: 'production',
      };
    case 'ACCOUNTANT':
      return {
        key: 'ACCOUNTANT',
        title: 'Accounts & GST Finance Dashboard',
        subtitle: 'Billed revenue, collections, customer dues, and monthly GST comparison.',
        permissionBadge: 'Level 4 · Create & Edit (No Delete)',
        canCreate: true,
        canEdit: true,
        canDelete: false,
        visibleSections: ['kpi-revenue', 'comparison-chart', 'finance'],
        defaultMetric: 'revenue',
      };
    case 'WEIGHBRIDGE_OPERATOR':
      return {
        key: 'WEIGHBRIDGE_OPERATOR',
        title: 'Weighbridge & Dispatch Dashboard',
        subtitle: 'Live truck weighing, tare/gross capture, and dispatch tracking.',
        permissionBadge: 'Level 5 · Create Only (No Delete)',
        canCreate: true,
        canEdit: false,
        canDelete: false,
        visibleSections: ['kpi-dispatches', 'comparison-chart', 'flow', 'operations'],
        defaultMetric: 'dispatches',
      };
    case 'HR_ADMIN':
      return {
        key: 'HR_ADMIN',
        title: 'HR & Compliance Dashboard',
        subtitle: 'Workforce attendance, payroll drafts, and permit expiry tracking.',
        permissionBadge: 'Level 6 · Create & Edit (No Delete)',
        canCreate: true,
        canEdit: true,
        canDelete: false,
        visibleSections: ['comparison-chart', 'compliance'],
        defaultMetric: 'production',
      };
    default:
      return {
        key: 'VIEWER',
        title: 'Read-Only Audit Dashboard',
        subtitle: 'Inspection-only view across KPIs and monthly trends.',
        permissionBadge: 'Level 7 · Read-Only',
        canCreate: false,
        canEdit: false,
        canDelete: false,
        visibleSections: ['kpi-revenue', 'kpi-production', 'kpi-dispatches', 'comparison-chart'],
        defaultMetric: 'revenue',
      };
  }
}
