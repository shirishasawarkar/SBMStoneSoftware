-- 0017_enhance_onboarding_business_details.sql
-- Enhance companies and onboarding_progress for Business Super Admin onboarding

ALTER TABLE companies
    ADD COLUMN IF NOT EXISTS legal_structure VARCHAR(64) NULL AFTER trade_name,
    ADD COLUMN IF NOT EXISTS other_legal_structure VARCHAR(120) NULL AFTER legal_structure,
    ADD COLUMN IF NOT EXISTS gst_registration_status VARCHAR(48) NULL AFTER other_legal_structure,
    ADD COLUMN IF NOT EXISTS pan_exception_reason VARCHAR(255) NULL AFTER pan,
    ADD COLUMN IF NOT EXISTS communication_address_json JSON NULL;

ALTER TABLE onboarding_progress
    ADD COLUMN IF NOT EXISTS business_operations_json JSON NULL AFTER business_type;
