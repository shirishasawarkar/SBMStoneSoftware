# Phase 16 — Optional AI Assistant

## 1. Objective
Implement an **Optional AI Assistant** behind a portable provider abstraction to assist authorized users with business report explanations and read-only natural language queries, with **zero uncontrolled database access**.

## 2. Requirements
- Must be strictly optional (`AI_ASSISTANT_ENABLED=false` by default) so the ERP operates 100% offline/locally without external AI APIs.
- Abstract LLM integration behind `AiProviderInterface` (supports local Ollama/HTTP LLM endpoint or external API configured via `.env`, plus disabled/mock driver).
- Never allow raw LLM-generated SQL execution against MySQL. Map user intents strictly to pre-approved, parameterized, RBAC- and tenant-scoped `ReportRepository` / `AssistantToolRegistry` methods.

## 3. Backend Tasks
- Implement `AiAssistantController` (`POST /v1/assistant/query`).
- Implement `AiProviderInterface`, `DisabledAiProvider`, `HttpAiProvider` (env-configured endpoint + key), and `AssistantToolRegistry` (whitelist of read-only summary queries enforcing `RbacMiddleware` and `company_id`/`plant_id`).
- Log every assistant prompt, invoked read-only tool, and user ID to `audit_logs` / `ai_query_logs`.

## 4. Frontend Tasks
- Build an optional MD3 Assistant Side Sheet / Page (`/assistant`) that renders cleanly when enabled and remains hidden or shows a disabled notice when `AI_ASSISTANT_ENABLED=false`.

## 5. Database Tasks
- Create migration `0015_create_ai_query_logs.sql` (`ai_query_logs`) recording `company_id`, `user_id`, `question`, `resolved_tool`, `status`, `created_at`.

## 6. Security Requirements
- **No dynamic SQL execution (`query()` with LLM output is strictly forbidden).**
- Enforce user's exact RBAC permissions before invoking any financial/HR tool (e.g., weighbridge operator cannot ask about payroll totals or profit margins).
- Strip PII/secrets from prompts sent to external providers if configured.

## 7. Acceptance Criteria
- With `AI_ASSISTANT_ENABLED=false`, ERP works normally and assistant endpoint returns `503 FEATURE_DISABLED` cleanly.
- Attempting to query unauthorized domain data (e.g., payroll without `payroll.view` or another company's sales) is blocked by server-side RBAC.

## 8. Testing Requirements
- Security tests verifying zero SQL injection / zero arbitrary SQL execution and strict RBAC enforcement across tools.
- Mocked `AiProviderInterface` tests for report summarization.
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0015`
- `AiProviderInterface` & whitelisted `AssistantToolRegistry`
- Optional MD3 Assistant UI

## 10. Completion Checklist
- [x] Feature flag `AI_ASSISTANT_ENABLED` works cleanly
- [x] Zero raw SQL execution from AI enforced
- [x] RBAC & tenant isolation enforced per tool
- [x] `PROJECT_STATUS.md` updated
