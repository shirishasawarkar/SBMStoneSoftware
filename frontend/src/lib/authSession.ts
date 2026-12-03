import { apiClient, ApiClientError } from './apiClient';
import { showSnackbar } from './islands/Snackbar';
import { closeModal } from './islands/ModalDialog';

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

let currentSession: AuthSessionPayload | null = null;

export function getCachedSession(): AuthSessionPayload | null {
  return currentSession;
}

export async function initAuthSession(requireAuth: boolean = true): Promise<AuthSessionPayload | null> {
  try {
    const res = await apiClient.get<AuthSessionPayload>('/auth/me');
    const session = res.data ?? null;
    if (!session) {
      if (requireAuth) window.location.href = '/login';
      return null;
    }

    currentSession = session;
    apiClient.setContext({
      csrfToken: session.csrf_token,
      companyId: session.active_context.company_id ?? undefined,
      plantId: session.active_context.plant_id ?? undefined,
    });

    renderShellContext(session);
    bindContextControls(session);
    window.dispatchEvent(new CustomEvent('sbm:session-ready', { detail: session }));
    return session;
  } catch (err) {
    if (err instanceof ApiClientError && err.status === 401) {
      if (requireAuth) {
        window.location.href = '/login';
      }
      return null;
    }
    return null;
  }
}

function renderShellContext(session: AuthSessionPayload): void {
  const pillLabel = document.querySelector('#context-switcher-btn .context-pill__label');
  const userNameEl = document.getElementById('shell-user-name');
  const userRoleEl = document.getElementById('shell-user-role');
  const logoutBtn = document.getElementById('logout-btn');

  const activeCompany = session.companies.find(
    (c) => Number(c.id) === Number(session.active_context.company_id)
  );
  const activePlant = activeCompany?.plants.find(
    (p) => Number(p.id) === Number(session.active_context.plant_id)
  );

  if (pillLabel) {
    if (activeCompany && activePlant) {
      pillLabel.textContent = `${activeCompany.trade_name} · ${activePlant.name}`;
    } else if (activeCompany) {
      pillLabel.textContent = activeCompany.trade_name;
    } else {
      pillLabel.textContent = 'Select Company / Plant';
    }
  }

  if (userNameEl) userNameEl.textContent = session.user.full_name;
  if (userRoleEl) userRoleEl.textContent = session.active_context.role_code ?? 'User';
  if (logoutBtn) logoutBtn.hidden = false;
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
          closeModal('context-switcher-modal');
          showSnackbar('Company & plant context updated.', 'success');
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
    window.location.href = '/login';
  });
}
