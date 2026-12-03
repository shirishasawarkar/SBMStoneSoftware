# Phase 13 — Notifications and Integrations

## 1. Objective
Implement the **In-App Notification Center**, abstracted **Email & SMS Provider Interfaces**, automated **Customer Payment Reminders** & **Compliance Expiry Reminders**, and immutable **Notification Delivery Logs**.

## 2. Requirements
- Support in-app notifications per user/company/plant with read/unread state.
- Abstract email (`MailerInterface`) and SMS/WhatsApp (`SmsProviderInterface`) delivery behind portable PHP interfaces, using local log/SMTP adapters during XAMPP development.
- Provide a PHP CLI scheduler command (`php database/jobs/run_reminders.php` or `backend/bin/run-reminders.php`) suitable for Windows Task Scheduler locally and standard Linux `cron` in cloud hosting.
- Record every outbound reminder attempt and status in `notification_logs`.

## 3. Backend Tasks
- Implement `NotificationController` (`/v1/notifications`, `/v1/notifications/{id}/read`, `/v1/reminders/dispatch`).
- Implement `LocalLogMailer`, `SmtpMailer` (configurable via `.env`), `LocalLogSmsProvider`, and `ReminderRunnerService` (evaluates upcoming/overdue compliance expiries & overdue finalized invoices).

## 4. Frontend Tasks
- Add Notification Bell badge + drawer/panel in `AppShell.astro` showing unread alerts.
- Build `/notifications` and `/notifications/logs` view (showing customer reminder & compliance reminder history and manual "Send Payment Reminder" action).

## 5. Database Tasks
- Create migration `0012_create_notifications_tables.sql` (`notifications`, `notification_logs`, `notification_templates`).

## 6. Security Requirements
- Enforce `company_id` and `user_id` ownership when reading/marking notifications.
- Store SMTP/SMS credentials strictly in `backend/.env`; never return secrets in notification logs or API responses.

## 7. Acceptance Criteria
- Running the PHP reminder CLI script generates in-app notifications and `notification_logs` entries for expiring compliance docs and overdue customer invoices without duplicate spamming on the same day.
- Swapping `MAILER_DRIVER=log` vs `smtp` requires zero business-service code changes.

## 8. Testing Requirements
- CLI & API tests for reminder generation idempotency, notification read/unread transitions, and abstracted mailer/SMS mock verification.
- `astro check` + `astro build`.

## 9. Expected Deliverables
- Migration `0012`
- Abstracted `MailerInterface` & `SmsProviderInterface` + local drivers
- Reminder CLI job & In-App Notification UI

## 10. Completion Checklist
- [x] In-app notification center working
- [x] Email & SMS abstractions + local log/SMTP drivers tested
- [x] Payment & compliance reminder CLI runner verified
- [x] `notification_logs` audit verified
- [x] `PROJECT_STATUS.md` updated
