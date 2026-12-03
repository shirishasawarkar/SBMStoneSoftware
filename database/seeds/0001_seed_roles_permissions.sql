-- Idempotent System Roles & Full ERP Permission Catalog

INSERT IGNORE INTO roles (id, company_id, code, name, description, is_system) VALUES
(1, NULL, 'OWNER', 'Company Owner', 'Full company, operational, financial, and administrative access', 1),
(2, NULL, 'PLANT_MANAGER', 'Plant Manager', 'Manages assigned plant operations, dispatches, production, and approvals', 1),
(3, NULL, 'WEIGHBRIDGE_OPERATOR', 'Weighbridge Operator', 'Operates weighbridge, vehicles, drivers, and dispatch challans', 1),
(4, NULL, 'ACCOUNTANT', 'Accountant', 'Manages invoices, credit/debit notes, supplier bills, receipts, and financial reports', 1),
(5, NULL, 'HR_ADMIN', 'HR & Compliance Officer', 'Manages employees, attendance, payroll, machinery, and compliance documents', 1),
(6, NULL, 'VIEWER', 'Read-Only Viewer', 'Read-only access to dashboards and operational views within assigned scope', 1);

INSERT IGNORE INTO permissions (code, module, description) VALUES
('company.manage', 'admin', 'Create or update companies and company settings'),
('plant.manage', 'admin', 'Create or update plants and plant settings'),
('user.manage', 'admin', 'Create or update users, roles, and plant access'),
('settings.manage', 'admin', 'Update company and plant operational settings'),
('audit.view', 'admin', 'View immutable audit logs'),
('master.view', 'masters', 'View customers, suppliers, and products'),
('master.manage', 'masters', 'Create and update customers, suppliers, and products'),
('rates.manage', 'masters', 'Manage product pricing and rate history'),
('quotation.view', 'commercial', 'View quotations'),
('quotation.manage', 'commercial', 'Create and update quotations'),
('booking.view', 'commercial', 'View customer bookings and sales orders'),
('booking.manage', 'commercial', 'Create bookings and sales orders'),
('booking.cancel', 'commercial', 'Cancel remaining quantities on bookings'),
('advance.view', 'commercial', 'View customer advances'),
('advance.create', 'commercial', 'Record customer advance receipts'),
('weighbridge.view', 'operations', 'View weighbridge tickets, vehicles, and drivers'),
('weighbridge.operate', 'operations', 'Record gross/tare weighments and manage fleet masters'),
('weighbridge.void', 'operations', 'Void or override weighbridge entries'),
('dispatch.view', 'operations', 'View dispatches and delivery statuses'),
('dispatch.create', 'operations', 'Create material dispatches against bookings or orders'),
('dispatch.deliver', 'operations', 'Mark dispatches as delivered'),
('inventory.view', 'inventory', 'View stock levels and stock transaction ledger'),
('production.manage', 'inventory', 'Record and post crusher production batches'),
('stock.adjust.request', 'inventory', 'Request manual stock adjustments'),
('stock.adjust.approve', 'inventory', 'Approve or reject stock adjustments including negative overrides'),
('invoice.view', 'finance', 'View sales invoices and credit/debit notes'),
('invoice.create', 'finance', 'Create draft sales invoices'),
('invoice.finalize', 'finance', 'Finalize sales invoices (immutable)'),
('invoice.credit_note', 'finance', 'Issue credit or debit notes against finalized invoices'),
('supplier_bill.manage', 'finance', 'Record and post supplier bills'),
('payment.view', 'finance', 'View receipts, payouts, and allocations'),
('payment.record', 'finance', 'Record customer receipts and supplier payments'),
('payment.allocate', 'finance', 'Allocate receipts or advances to invoices and bills'),
('hr.view', 'hr', 'View employee roster and attendance'),
('hr.manage', 'hr', 'Create and update employees'),
('attendance.mark', 'hr', 'Record daily attendance'),
('payroll.manage', 'hr', 'Generate, approve, and pay payroll runs'),
('machinery.view', 'machinery', 'View machinery, maintenance, and fuel logs'),
('machinery.manage', 'machinery', 'Manage machinery, maintenance schedules, repairs, and fuel logs'),
('compliance.view', 'compliance', 'View compliance documents and expiry status'),
('compliance.manage', 'compliance', 'Upload compliance documents and manage renewal statuses'),
('notifications.view', 'notifications', 'View in-app notifications and reminder logs'),
('notifications.manage', 'notifications', 'Send reminders and manage notification templates'),
('reports.operational.view', 'reports', 'View production, sales, and inventory dashboards/reports'),
('reports.financial.view', 'reports', 'View GST registers, statements, and financial reports'),
('assistant.query', 'assistant', 'Query optional AI assistant within permitted scope');

-- OWNER gets all permissions
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- PLANT_MANAGER
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 2, id FROM permissions WHERE code IN (
    'master.view','master.manage','rates.manage',
    'quotation.view','quotation.manage','booking.view','booking.manage','booking.cancel',
    'advance.view','advance.create',
    'weighbridge.view','weighbridge.operate','weighbridge.void',
    'dispatch.view','dispatch.create','dispatch.deliver',
    'inventory.view','production.manage','stock.adjust.request','stock.adjust.approve',
    'invoice.view','invoice.create','invoice.finalize',
    'supplier_bill.manage','payment.view','payment.record','payment.allocate',
    'hr.view','attendance.mark',
    'machinery.view','machinery.manage',
    'compliance.view','compliance.manage',
    'notifications.view','reports.operational.view','assistant.query'
);

-- WEIGHBRIDGE_OPERATOR
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 3, id FROM permissions WHERE code IN (
    'master.view','booking.view','weighbridge.view','weighbridge.operate',
    'dispatch.view','dispatch.create','dispatch.deliver','inventory.view','notifications.view'
);

-- ACCOUNTANT
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 4, id FROM permissions WHERE code IN (
    'master.view','master.manage','rates.manage',
    'quotation.view','booking.view','advance.view','advance.create',
    'dispatch.view','inventory.view',
    'invoice.view','invoice.create','invoice.finalize','invoice.credit_note',
    'supplier_bill.manage','payment.view','payment.record','payment.allocate',
    'reports.operational.view','reports.financial.view','notifications.view','notifications.manage','assistant.query'
);

-- HR_ADMIN
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 5, id FROM permissions WHERE code IN (
    'hr.view','hr.manage','attendance.mark','payroll.manage',
    'machinery.view','machinery.manage','compliance.view','compliance.manage','notifications.view'
);

-- VIEWER
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 6, id FROM permissions WHERE code IN (
    'master.view','quotation.view','booking.view','advance.view',
    'weighbridge.view','dispatch.view','inventory.view','invoice.view',
    'payment.view','hr.view','machinery.view','compliance.view',
    'notifications.view','reports.operational.view'
);
