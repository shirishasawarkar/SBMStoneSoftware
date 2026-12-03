# Phase 4 — Company, Plant, Users and Settings

**Status:** `Completed` (see `PROJECT_STATUS.md`)

## 1. Objective
Implement administrative CRUD and workflows for managing Companies, multiple Plants per company, User accounts, Role assignments, Plant access permissions, and Company/Plant settings.

## 2. Requirements
- Support creating/updating companies (legal name, trade name, GSTIN, PAN, base currency) and multiple crusher plants under each company.
- Support creating users, assigning roles per company (`user_company_roles`), and restricting plant access (`all_plants` vs `user_plant_access`).
- Support company/plant settings (document number prefixes, default GST state code, weighbridge unit configuration).

## 3. Backend Tasks
- Implement `CompanyController`, `PlantController`, `UserController`, `RoleController`, `SettingsController` under `/v1/companies`, `/v1/plants`, `/v1/users`, `/v1/roles`, `/v1/settings`.
- Implement corresponding `Validators/`, `Services/`, and `Repositories/` with strict tenant authorization (only super-admins create new companies; company owners manage their own company's plants/users/settings).
- Record `before_json` and `after_json` in `audit_logs` on every user role, plant access, or settings mutation.

## 4. Frontend Tasks
- Build MD3 pages/views for:
  - `/settings/companies` & `/settings/plants`
  - `/settings/users` (create/edit user, assign role & allowed plants)
  - `/settings/roles` (read-only/editable permission matrix)
  - `/settings/general` (numbering prefixes & operational defaults)
- Wire active Company/Plant switcher in `AppShell.astro` to persist server-validated context.

## 5. Database Tasks
- Create migration `0003_create_company_settings.sql` for `company_settings` (with `UNIQUE (company_id, plant_id, setting_key)` or normalized nullable key handling).

## 6. Security Requirements
- Never return `password_hash` in user API responses.
- Enforce password strength policy (>=10 chars) on user creation/reset.
- Prevent non-super-admin users from escalating their own role or accessing another company's user list.

## 7. Acceptance Criteria
- Switching active plant updates context across subsequent API calls and rejects unauthorized plants.
- Creating a user with restricted plant access prevents them from querying data in other plants of the same company.

## 8. Testing Requirements
- API tests for Company/Plant CRUD, User role assignment, privilege escalation prevention, and cross-plant isolation.
- Frontend `astro check` + `astro build` + end-to-end UI CRUD verification.

## 9. Expected Deliverables
- Company, Plant, User, Role, and Settings APIs and UI pages
- Migration `0003` and audit trail verification

## 10. Completion Checklist
- [x] Company & multi-plant management working
- [x] User & plant-access RBAC management working
- [x] Company/plant settings persisted & audited
- [x] Security & isolation tests pass
- [x] `PROJECT_STATUS.md` updated
