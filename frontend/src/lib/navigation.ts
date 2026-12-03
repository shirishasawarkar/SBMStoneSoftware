export interface NavItem {
  id: string;
  label: string;
  shortLabel: string;
  href: string;
  icon: string;
  phaseBadge?: string;
  planned?: boolean;
  primaryMobile?: boolean;
}

export interface NavGroup {
  title: string;
  items: NavItem[];
}

export const NAV_GROUPS: NavGroup[] = [
  {
    title: 'Overview',
    items: [
      { id: 'dashboard', label: 'Dashboard', shortLabel: 'Home', href: '/', icon: '◈', primaryMobile: true },
      { id: 'reports', label: 'Reports & Statements', shortLabel: 'Reports', href: '/reports', icon: '📊' },
      { id: 'assistant', label: 'AI Report Assistant', shortLabel: 'Assistant', href: '/assistant', icon: '✦' },
      { id: 'ui-kit', label: 'MD3 UI Kit', shortLabel: 'UI Kit', href: '/ui-kit', icon: '⊞' },
    ],
  },
  {
    title: 'Masters & Rates',
    items: [
      { id: 'customers', label: 'Customers', shortLabel: 'Customers', href: '/masters/customers', icon: '👥', primaryMobile: true },
      { id: 'suppliers', label: 'Suppliers', shortLabel: 'Suppliers', href: '/masters/suppliers', icon: '🏭' },
      { id: 'products', label: 'Products & Aggregates', shortLabel: 'Products', href: '/masters/products', icon: '⬡' },
      { id: 'rates', label: 'Product Rates', shortLabel: 'Rates', href: '/masters/rates', icon: '₹' },
    ],
  },
  {
    title: 'Operations & Sales',
    items: [
      { id: 'quotations', label: 'Quotations', shortLabel: 'Quotes', href: '/commercial/quotations', icon: '📄' },
      { id: 'bookings', label: 'Customer Bookings', shortLabel: 'Bookings', href: '/commercial/bookings', icon: '⛟', primaryMobile: true },
      { id: 'sales-orders', label: 'Sales Orders', shortLabel: 'Orders', href: '/commercial/sales-orders', icon: '📋' },
      { id: 'advances', label: 'Customer Advances', shortLabel: 'Advances', href: '/commercial/advances', icon: '💳' },
      { id: 'weighbridge', label: 'Weighbridge Console', shortLabel: 'Weight', href: '/operations/weighbridge', icon: '⚖' },
      { id: 'dispatches', label: 'Dispatches & Delivery', shortLabel: 'Dispatch', href: '/operations/dispatches', icon: '🚚' },
      { id: 'fleet-master', label: 'Vehicles & Drivers', shortLabel: 'Fleet', href: '/operations/fleet', icon: '🪪' },
      { id: 'inventory', label: 'Stock & Ledger', shortLabel: 'Stock', href: '/inventory/stock', icon: '▣' },
      { id: 'production', label: 'Crusher Production', shortLabel: 'Crusher', href: '/inventory/production', icon: '🪨' },
      { id: 'adjustments', label: 'Stock Adjustments', shortLabel: 'Adjust', href: '/inventory/adjustments', icon: '±' },
    ],
  },
  {
    title: 'Finance & Compliance',
    items: [
      { id: 'invoices', label: 'Sales Invoices', shortLabel: 'Invoices', href: '/finance/invoices', icon: '🧾', primaryMobile: true },
      { id: 'payments', label: 'Payments & Allocations', shortLabel: 'Payments', href: '/finance/payments', icon: '₹' },
      { id: 'supplier-bills', label: 'Supplier Bills', shortLabel: 'Bills', href: '/finance/bills', icon: '📑' },
      { id: 'outstanding', label: 'Outstanding Balances', shortLabel: 'Balances', href: '/finance/outstanding', icon: '⚖' },
      { id: 'compliance', label: 'Compliance & Expiry', shortLabel: 'Compliance', href: '/compliance/documents', icon: '✓' },
      { id: 'notifications', label: 'Notifications & Alerts', shortLabel: 'Alerts', href: '/notifications', icon: '🔔' },
    ],
  },
  {
    title: 'HR & Payroll',
    items: [
      { id: 'hr-employees', label: 'Employees & Labour', shortLabel: 'Staff', href: '/hr/employees', icon: '👷' },
      { id: 'hr-attendance', label: 'Attendance Register', shortLabel: 'Attend', href: '/hr/attendance', icon: '📅' },
      { id: 'hr-payroll', label: 'Payroll & Wages', shortLabel: 'Payroll', href: '/hr/payroll', icon: '💵' },
      { id: 'machinery-register', label: 'Machinery Health', shortLabel: 'Machines', href: '/machinery/register', icon: '🛠' },
      { id: 'machinery-maint', label: 'Maintenance Logs', shortLabel: 'Maint', href: '/machinery/maintenance', icon: '🔧' },
      { id: 'machinery-fuel', label: 'Fuel & Trip Costs', shortLabel: 'Fuel', href: '/machinery/fuel', icon: '⛽' },
    ],
  },
  {
    title: 'Administration',
    items: [
      { id: 'companies', label: 'Companies', shortLabel: 'Companies', href: '/settings/companies', icon: '🏢' },
      { id: 'plants', label: 'Plants', shortLabel: 'Plants', href: '/settings/plants', icon: '⚙' },
      { id: 'users', label: 'Users & Access', shortLabel: 'Users', href: '/settings/users', icon: '👤' },
      { id: 'roles', label: 'Roles & Permissions', shortLabel: 'Roles', href: '/settings/roles', icon: '🔑' },
      { id: 'general-settings', label: 'Settings', shortLabel: 'Settings', href: '/settings/general', icon: '☰' },
      { id: 'saas-tenants', label: 'Tenants & Plans', shortLabel: 'Tenants', href: '/admin/tenants', icon: '☁' },
    ],
  },
];
