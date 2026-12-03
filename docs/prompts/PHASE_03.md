# Phase 3 — Database, Authentication and Security

**Status:** `Completed` (see `PROJECT_STATUS.md`)

## 1. Objective
Implement core MySQL/MariaDB identity, RBAC, audit, and idempotency tables alongside PHP session/CSRF authentication APIs, server-side authorization middleware, and strict multi-company/multi-plant tenant isolation.

## 2. Requirements
- Support secure user login, logout, current-user session bootstrap (`/v1/auth/me`), CSRF token issuance (`/v1/auth/csrf`), and active company/plant context switching.
- Enforce Role-Based Access Control (RBAC) and plant-level access checks on every protected route.
- Enforce brute-force login throttling, password hashing (`password_hash`), and immutable `audit_logs`.

## 3. Backend Tasks
- Implement `AuthController` (`POST /v1/auth/login`, `POST /v1/auth/logout`, `GET /v1/auth/me`, `GET /v1/auth/csrf`, `POST /v1/auth/switch-context`).
- Implement `AuthValidator`, `AuthService`, `UserRepository`, `RbacRepository`, `SessionManager`.
- Implement middleware pipeline: `AuthMiddleware`, `CsrfMiddleware`, `CompanyPlantScopeMiddleware`, `RbacMiddleware`, `IdempotencyMiddleware` (contract ready for Phase 6+ financial routes).
- Wire `AuditService` to log login success/failure, logout, and context switches.

## 4. Frontend Tasks
- Build `/login` page with MD3 form validation, error snackbars, and redirect flow.
- Connect `AppShell.astro` to `/v1/auth/me` so unauthenticated users redirect to `/login` and authenticated users see their permitted companies/plants and logout action.

## 5. Database Tasks
- Create migrations `0002_create_core_tenancy_auth_tables.sql` (`companies`, `plants`, `users`, `roles`, `permissions`, `role_permissions`, `user_company_roles`, `user_plant_access`, `login_attempts`, `audit_logs`, `idempotency_keys`).
- Create idempotent seed `0001_seed_roles_permissions.sql` (default system roles: `OWNER`, `PLANT_MANAGER`, `WEIGHBRIDGE_OPERATOR`, `ACCOUNTANT`, `HR_ADMIN`, `VIEWER` + full permission catalog) and local dev bootstrap CLI command/seed for initial super-admin + sample company/plant.

## 6. Security Requirements
- `PDO::ATTR_EMULATE_PREPARES => false` and prepared statements on all queries.
- `session.use_strict_mode = 1`, `HttpOnly`, `SameSite=Lax`, `session_regenerate_id(true)` on login.
- Constant-time CSRF validation (`hash_equals`) on all mutating routes.
- Sliding-window rate limit on `login_attempts` by email + IP.

## 7. Acceptance Criteria
- Unauthenticated requests to protected endpoints return `401`.
- Mutating requests without valid `X-CSRF-Token` return `403 CSRF_INVALID`.
- Users cannot access companies or plants outside `user_company_roles` / `user_plant_access` (`403 TENANT_ACCESS_DENIED`).
- `audit_logs` records every authentication event.

## 8. Testing Requirements
- Automated PHP API integration tests covering login, invalid password lockout, CSRF rejection, RBAC denial (`403`), and cross-company/plant isolation (`403`).
- Verify `migrate.php` and `seed.php` run cleanly on fresh MySQL `sbm_stone` database.

## 9. Expected Deliverables
- Core tenancy/auth/RBAC migrations & seeds
- PHP auth & middleware pipeline
- Frontend `/login` & authenticated shell integration
- Passing auth/security integration test suite

## 10. Completion Checklist
- [x] Core MySQL migrations and role/permission seeds applied
- [x] Login, logout, CSRF, and `/auth/me` working end-to-end
- [x] RBAC + company/plant isolation tests pass
- [x] Audit logging verified in `audit_logs`
- [x] `PROJECT_STATUS.md` updated
