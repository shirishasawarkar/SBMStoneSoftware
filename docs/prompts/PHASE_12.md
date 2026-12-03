# Phase 12 — Compliance and Environmental Documents

## 1. Objective
Implement **Compliance & Environmental Document** management (`CTO`, `CTE`, `QUARRY_LEASE`, `EXPLOSIVES`, `WEIGHBRIDGE_STAMPING`, `POLLUTION_CHECK`, `INSURANCE`) with strict separation between document `expiry_date` and `renewal_status`, secure document file uploads via `StorageInterface`, and expiry reminder schedules.

## 2. Requirements
- Track issuing authority, document number, issue date, expiry date, and attached PDF/image copy.
- Keep `expiry_date` strictly independent of `renewal_status` (`NONE`, `APPLIED`, `UNDER_REVIEW`, `APPROVED`, `REJECTED`) + `renewal_applied_at` + `renewal_reference` so expired/overdue certificates remain flagged until an approved renewal updates the new certificate/expiry date.
- Support configurable reminder lead times (e.g., 60 / 30 / 15 / 7 days prior to expiry).

## 3. Backend Tasks
- Implement `ComplianceController` (`/v1/compliance-documents`, `/v1/compliance-documents/{id}/renewal-status`, `/v1/compliance-documents/{id}/file`).
- Implement `ComplianceService` using `StorageInterface` (`LocalFilesystemStorage` writing safely under `backend/storage/uploads/`) for document upload/download streaming.
- Implement `ComplianceExpiryEvaluator` calculating `EXPIRED`, `EXPIRING_SOON`, and `VALID` purely from `expiry_date` vs current date.

## 4. Frontend Tasks
- Build MD3 Compliance Dashboard showing separate **Expiry Status** chips (`Expired`, `Expiring in X days`, `Valid`) alongside **Renewal Application Status** chips (`Not Applied`, `Applied`, `Under Review`), plus upload/download and renewal status update modals.

## 5. Database Tasks
- Create migration `0011_create_compliance_tables.sql` (`compliance_documents`, `compliance_reminder_rules`) indexed by `(company_id, plant_id, expiry_date)`.

## 6. Security Requirements
- Validate uploaded file MIME types (PDF/JPEG/PNG only), max file size, and sanitize filenames; store files outside `backend/public/` and stream via authenticated endpoint checking `company_id` + `plant_id` + RBAC (`compliance.view`, `compliance.manage`).
- Audit every document edit, upload, and renewal status change.

## 7. Acceptance Criteria
- Marking a document's `renewal_status = 'APPLIED'` does **not** clear its `EXPIRED` or `EXPIRING_SOON` alert based on `expiry_date`.
- Files cannot be fetched directly via Apache URL without passing server-side auth/tenant checks.

## 8. Testing Requirements
- API tests for expiry vs renewal independence, invalid upload MIME rejection, and cross-company download denial (`403`/`404`).
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0011`
- Compliance API & secure file download handler
- MD3 Compliance & Expiry Reminder UI

## 10. Completion Checklist
- [x] Separate `expiry_date` vs `renewal_status` enforced
- [x] Safe upload/download via `StorageInterface` verified
- [x] Reminder threshold evaluation tested
- [x] Audit logging verified
- [x] `PROJECT_STATUS.md` updated
