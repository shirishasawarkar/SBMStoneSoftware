import { stripBase } from './url';

export interface NavItem {
  id: string;
  label: string;
  shortLabel: string;
  href: string;
  icon: string;
  phaseBadge?: string;
  planned?: boolean;
  primaryMobile?: boolean;
  /** Empty / omitted = visible to any authenticated role */
  viewPerms?: string[];
  /** Empty / omitted = read-only page; non-empty requires at least one permission to mutate */
  writePerms?: string[];
}

export interface NavGroup {
  title: string;
  items: NavItem[];
}

export const NAV_GROUPS: NavGroup[] = [
  {
    title: 'Overview',
    items: [
      {
        id: 'dashboard',
        label: 'Dashboard',
        shortLabel: 'Home',
        href: '/',
        icon: '◈',
        primaryMobile: true,
      },
      {
        id: 'reports',
        label: 'Reports & Statements',
        shortLabel: 'Reports',
        href: '/reports',
        icon: '📊',
        viewPerms: ['reports.operational.view', 'reports.financial.view'],
      },
      {
        id: 'assistant',
        label: 'AI Report Assistant (Soon)',
        shortLabel: 'Assistant',
        href: '/assistant',
        icon: '✦',
        viewPerms: ['assistant.query'],
        writePerms: ['assistant.query'],
      },
    ],
  },
  {
    title: 'Accounts & Khata',
    items: [
      {
        id: 'accounts-dues',
        label: 'Dues, Advances & WhatsApp',
        shortLabel: 'Dues',
        href: '/accounts/dues',
        icon: '💬',
      },
      {
        id: 'accounts-cashbook',
        label: 'Daily Cashbook',
        shortLabel: 'Cashbook',
        href: '/accounts/cashbook',
        icon: '📒',
      },
      {
        id: 'invoicing',
        label: 'GST Invoicing & GSTR-1',
        shortLabel: 'GST Bills',
        href: '/invoicing',
        icon: '🧾',
      },
      {
        id: 'royalty',
        label: 'Mining Royalty & Passes',
        shortLabel: 'Royalty',
        href: '/royalty',
        icon: '⛏️',
      },
    ],
  },
  {
    title: 'Production & Stockyard',
    items: [
      {
        id: 'production-shifts',
        label: 'Crushing Shift Entry',
        shortLabel: 'Shifts',
        href: '/production/shifts',
        icon: '⚙️',
      },
      {
        id: 'production-downtime',
        label: 'Machine Downtime',
        shortLabel: 'Downtime',
        href: '/production/downtime',
        icon: '🔧',
      },
      {
        id: 'quarry-blasting',
        label: 'Quarry Blasting Register',
        shortLabel: 'Blasting',
        href: '/quarry/blasting',
        icon: '💥',
      },
      {
        id: 'inventory-stockyard',
        label: 'Live Stockyard & Audit',
        shortLabel: 'Stockyard',
        href: '/inventory/stockyard',
        icon: '🪨',
      },
    ],
  },
  {
    title: 'Masters & Rates',
    items: [
      {
        id: 'customers',
        label: 'Customers',
        shortLabel: 'Customers',
        href: '/masters/customers',
        icon: '👥',
        primaryMobile: true,
        viewPerms: ['master.view'],
        writePerms: ['master.manage'],
      },
      {
        id: 'suppliers',
        label: 'Suppliers',
        shortLabel: 'Suppliers',
        href: '/masters/suppliers',
        icon: '🏭',
        viewPerms: ['master.view'],
        writePerms: ['master.manage'],
      },
      {
        id: 'products',
        label: 'Materials Master',
        shortLabel: 'Materials',
        href: '/masters/materials',
        icon: '⬡',
        viewPerms: ['master.view'],
        writePerms: ['master.manage'],
      },
      {
        id: 'rates',
        label: 'Site-Wise Rate Cards',
        shortLabel: 'Rate Cards',
        href: '/masters/rate-cards',
        icon: '₹',
        viewPerms: ['master.view', 'rates.manage'],
        writePerms: ['rates.manage'],
      },
      {
        id: 'vehicles-master',
        label: 'Vehicles Master',
        shortLabel: 'Vehicles',
        href: '/masters/vehicles',
        icon: '🚛',
        viewPerms: ['master.view'],
        writePerms: ['master.manage'],
      },
    ],
  },
  {
    title: 'Crusher Operations & Sales',
    items: [
      {
        id: 'quotations',
        label: 'Quotations',
        shortLabel: 'Quotes',
        href: '/commercial/quotations',
        icon: '📄',
        viewPerms: ['quotation.view'],
        writePerms: ['quotation.manage'],
      },
      {
        id: 'bookings',
        label: 'Customer Bookings',
        shortLabel: 'Bookings',
        href: '/commercial/bookings',
        icon: '⛟',
        primaryMobile: true,
        viewPerms: ['booking.view'],
        writePerms: ['booking.manage', 'booking.cancel'],
      },
      {
        id: 'sales-orders',
        label: 'Sales Orders',
        shortLabel: 'Orders',
        href: '/commercial/sales-orders',
        icon: '📋',
        viewPerms: ['booking.view'],
        writePerms: ['booking.manage'],
      },
      {
        id: 'advances',
        label: 'Customer Advances',
        shortLabel: 'Advances',
        href: '/commercial/advances',
        icon: '💳',
        viewPerms: ['advance.view'],
        writePerms: ['advance.create'],
      },
      {
        id: 'weighbridge',
        label: 'Weighbridge Console',
        shortLabel: 'Weight',
        href: '/operations/weighbridge',
        icon: '⚖',
        viewPerms: ['weighbridge.view'],
        writePerms: ['weighbridge.operate', 'weighbridge.void'],
      },
      {
        id: 'dispatches',
        label: 'Dispatches & Delivery',
        shortLabel: 'Dispatch',
        href: '/operations/dispatches',
        icon: '🚚',
        viewPerms: ['dispatch.view'],
        writePerms: ['dispatch.create', 'dispatch.deliver'],
      },
      {
        id: 'fleet-master',
        label: 'Vehicles & Drivers',
        shortLabel: 'Fleet',
        href: '/operations/fleet',
        icon: '🪪',
        viewPerms: ['weighbridge.view', 'dispatch.view', 'machinery.view'],
        writePerms: ['master.manage', 'machinery.manage', 'weighbridge.operate'],
      },
      {
        id: 'inventory',
        label: 'Stock & Ledger',
        shortLabel: 'Stock',
        href: '/inventory/stock',
        icon: '▣',
        viewPerms: ['inventory.view'],
        writePerms: ['production.manage'],
      },
      {
        id: 'production',
        label: 'Crusher Production',
        shortLabel: 'Crusher',
        href: '/inventory/production',
        icon: '🪨',
        viewPerms: ['inventory.view', 'production.manage'],
        writePerms: ['production.manage'],
      },
      {
        id: 'adjustments',
        label: 'Stock Adjustments',
        shortLabel: 'Adjust',
        href: '/inventory/adjustments',
        icon: '±',
        viewPerms: ['stock.adjust.request', 'stock.adjust.approve'],
        writePerms: ['stock.adjust.request', 'stock.adjust.approve'],
      },
    ],
  },
  {
    title: 'Finance & Compliance',
    items: [
      {
        id: 'invoices',
        label: 'Sales Invoices',
        shortLabel: 'Invoices',
        href: '/finance/invoices',
        icon: '🧾',
        primaryMobile: true,
        viewPerms: ['invoice.view'],
        writePerms: ['invoice.create', 'invoice.finalize', 'invoice.credit_note'],
      },
      {
        id: 'payments',
        label: 'Payments & Allocations',
        shortLabel: 'Payments',
        href: '/finance/payments',
        icon: '₹',
        viewPerms: ['payment.view'],
        writePerms: ['payment.record', 'payment.allocate'],
      },
      {
        id: 'supplier-bills',
        label: 'Supplier Bills',
        shortLabel: 'Bills',
        href: '/finance/bills',
        icon: '📑',
        viewPerms: ['supplier_bill.manage'],
        writePerms: ['supplier_bill.manage'],
      },
      {
        id: 'outstanding',
        label: 'Outstanding Balances',
        shortLabel: 'Balances',
        href: '/finance/outstanding',
        icon: '⚖',
        viewPerms: ['invoice.view', 'payment.view'],
      },
      {
        id: 'compliance',
        label: 'Compliance & Expiry',
        shortLabel: 'Compliance',
        href: '/compliance/documents',
        icon: '✓',
        viewPerms: ['compliance.view'],
        writePerms: ['compliance.manage'],
      },
      {
        id: 'notifications',
        label: 'Notifications & Alerts',
        shortLabel: 'Alerts',
        href: '/notifications',
        icon: '🔔',
        viewPerms: ['notifications.view'],
        writePerms: ['notifications.manage'],
      },
    ],
  },
  {
    title: 'HR & Machinery',
    items: [
      {
        id: 'hr-employees',
        label: 'Employees & Labour',
        shortLabel: 'Staff',
        href: '/hr/employees',
        icon: '👷',
        viewPerms: ['hr.view'],
        writePerms: ['hr.manage'],
      },
      {
        id: 'hr-attendance',
        label: 'Attendance Register',
        shortLabel: 'Attend',
        href: '/hr/attendance',
        icon: '📅',
        viewPerms: ['hr.view', 'attendance.mark'],
        writePerms: ['attendance.mark'],
      },
      {
        id: 'hr-payroll',
        label: 'Payroll & Wages',
        shortLabel: 'Payroll',
        href: '/hr/payroll',
        icon: '💵',
        viewPerms: ['payroll.manage'],
        writePerms: ['payroll.manage'],
      },
      {
        id: 'machinery-register',
        label: 'Machinery Health',
        shortLabel: 'Machines',
        href: '/machinery/register',
        icon: '🛠',
        viewPerms: ['machinery.view'],
        writePerms: ['machinery.manage'],
      },
      {
        id: 'machinery-maint',
        label: 'Maintenance Logs',
        shortLabel: 'Maint',
        href: '/machinery/maintenance',
        icon: '🔧',
        viewPerms: ['machinery.view'],
        writePerms: ['machinery.manage'],
      },
      {
        id: 'machinery-fuel',
        label: 'Fuel & Trip Costs',
        shortLabel: 'Fuel',
        href: '/machinery/fuel',
        icon: '⛽',
        viewPerms: ['machinery.view'],
        writePerms: ['machinery.manage'],
      },
    ],
  },
  {
    title: 'Administration',
    items: [
      {
        id: 'users',
        label: 'Users & Access',
        shortLabel: 'Users',
        href: '/settings/users',
        icon: '👤',
        viewPerms: ['user.manage'],
        writePerms: ['user.manage'],
      },
      {
        id: 'roles',
        label: 'Roles & Permissions',
        shortLabel: 'Roles',
        href: '/settings/roles',
        icon: '🔑',
        viewPerms: ['user.manage'],
        writePerms: ['user.manage'],
      },
      {
        id: 'general-settings',
        label: 'Crusher Business Settings',
        shortLabel: 'Settings',
        href: '/settings/general',
        icon: '☰',
        viewPerms: ['settings.manage'],
        writePerms: ['settings.manage'],
      },
    ],
  },
];

export const ALL_NAV_ITEMS: NavItem[] = NAV_GROUPS.flatMap((g) => g.items);

export function findNavItemByPath(pathname: string): NavItem | undefined {
  const normalized = stripBase(pathname);
  return ALL_NAV_ITEMS.find((item) => item.href === normalized);
}
