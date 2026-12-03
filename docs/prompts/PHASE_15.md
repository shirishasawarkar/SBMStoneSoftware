# Phase 15 — SaaS Readiness

## 1. Objective
Prepare the **Multi-Company Tenant Lifecycle**, **Plan & Quota Management**, **Subscription-Ready Architecture**, strict tenant isolation verification, and future billing integration hooks without introducing cloud-locked infrastructure.

## 2. Requirements
- Support tenant onboarding/provisioning (`TRIAL`, `ACTIVE`, `SUSPENDED`, `ARCHIVED`) and plan quotas (`max_plants`, `max_users`, `storage_quota_mb`).
- Enforce quota checks cleanly in `PlantService` and `UserService` when adding plants or active users.
- Provide `BillingGatewayInterface` abstraction so future payment gateways (e.g., Razorpay/Stripe) can plug in during cloud rollout without changing core ERP services.

## 3. Backend Tasks
- Implement `TenantAdminController`, `SubscriptionController` (super-admin scoped).
- Implement `TenantProvisioningService` (creates company + initial plant + owner role assignment atomically), `QuotaEnforcementService`, and `BillingGatewayInterface` + `LocalManualBillingGateway`.
- Audit all repositories to guarantee 100% `company_id` coverage on tenant-owned tables.

## 4. Frontend Tasks
- Build Super-Admin MD3 Tenant Management & Subscription Plan view (`/admin/tenants`, `/admin/plans`) and Company Subscription Status banner/settings view.

## 5. Database Tasks
- Create migration `0014_create_saas_subscription_tables.sql` (`saas_plans`, `company_subscriptions`, `subscription_events`) and add `tenant_status` column to `companies`.

## 6. Security Requirements
- Restrict tenant provisioning and plan changes strictly to `is_super_admin = 1` accounts (`403` for standard company owners).
- Block login/API mutations for `SUSPENDED` tenants (`403 TENANT_SUSPENDED`) while allowing super-admin audit/reactivation.

## 7. Acceptance Criteria
- Exceeding `max_plants` or `max_users` for a company's plan returns `409 QUOTA_EXCEEDED`.
- Suspended companies cannot issue dispatches, invoices, or logins.
- Cross-tenant automated isolation test suite passes across every business module.

## 8. Testing Requirements
- Multi-tenant isolation audit test across all Phase 4–14 endpoints.
- Plan quota enforcement & tenant lifecycle state transition tests.
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0014`
- Tenant provisioning, quota enforcement & billing gateway abstraction
- Super-admin Tenant & Plan UI

## 10. Completion Checklist
- [x] Multi-company tenant lifecycle implemented
- [x] Plan quotas (`max_plants`, `max_users`) enforced
- [x] `BillingGatewayInterface` abstracted
- [x] Full cross-tenant isolation test suite passes
- [x] `PROJECT_STATUS.md` updated
