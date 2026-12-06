import { c as createComponent, m as maybeRenderHead, d as addAttribute, s as spreadAttributes, f as renderSlot, a as renderTemplate, g as createAstro, b as renderScript, h as defineScriptVars, r as renderComponent, e as renderHead } from './astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
/* empty css                           */
import 'clsx';

const $$Astro$2 = createAstro();
const $$MdButton = createComponent(($$result, $$props, $$slots) => {
  const Astro2 = $$result.createAstro($$Astro$2, $$props, $$slots);
  Astro2.self = $$MdButton;
  const {
    variant = "filled",
    size = "md",
    type = "button",
    href,
    id,
    disabled = false,
    fullWidth = false,
    ariaLabel,
    class: className = "",
    dataAttributes = {}
  } = Astro2.props;
  const dataProps = Object.fromEntries(
    Object.entries(dataAttributes).map(([k, v]) => [`data-${k}`, v])
  );
  return renderTemplate`${href ? renderTemplate`${maybeRenderHead()}<a${addAttribute(id, "id")}${addAttribute(href, "href")}${addAttribute(ariaLabel, "aria-label")}${addAttribute(["md-btn", `md-btn--${variant}`, `md-btn--${size}`, fullWidth && "md-btn--full", className], "class:list")}${spreadAttributes(dataProps)} data-astro-cid-yazhhi74>${renderSlot($$result, $$slots["default"])}</a>` : renderTemplate`<button${addAttribute(id, "id")}${addAttribute(type, "type")}${addAttribute(disabled, "disabled")}${addAttribute(ariaLabel, "aria-label")}${addAttribute(["md-btn", `md-btn--${variant}`, `md-btn--${size}`, fullWidth && "md-btn--full", className], "class:list")}${spreadAttributes(dataProps)} data-astro-cid-yazhhi74>${renderSlot($$result, $$slots["default"])}</button>`}`;
}, "C:/xampp/htdocs/SBM/frontend/src/components/ui/MdButton.astro", void 0);

const $$Astro$1 = createAstro();
const $$MdModal = createComponent(($$result, $$props, $$slots) => {
  const Astro2 = $$result.createAstro($$Astro$1, $$props, $$slots);
  Astro2.self = $$MdModal;
  const { id, title, description } = Astro2.props;
  return renderTemplate`${maybeRenderHead()}<div${addAttribute(id, "id")} class="md-modal-backdrop" role="dialog" aria-modal="true"${addAttribute(`${id}-title`, "aria-labelledby")}${addAttribute(description ? `${id}-desc` : void 0, "aria-describedby")} hidden data-astro-cid-3hjroeu3> <div class="md-modal" tabindex="-1" data-astro-cid-3hjroeu3> <header class="md-modal__header" data-astro-cid-3hjroeu3> <div data-astro-cid-3hjroeu3> <h2${addAttribute(`${id}-title`, "id")} class="md-modal__title" data-astro-cid-3hjroeu3>${title}</h2> ${description && renderTemplate`<p${addAttribute(`${id}-desc`, "id")} class="md-modal__desc" data-astro-cid-3hjroeu3>${description}</p>`} </div> <button type="button" class="md-modal__close" aria-label="Close dialog"${addAttribute(id, "data-modal-close")} data-astro-cid-3hjroeu3>
✕
</button> </header> <div class="md-modal__body" data-astro-cid-3hjroeu3> ${renderSlot($$result, $$slots["default"])} </div> ${Astro2.slots.has("footer") && renderTemplate`<footer class="md-modal__footer" data-astro-cid-3hjroeu3> ${renderSlot($$result, $$slots["footer"])} </footer>`} </div> </div> `;
}, "C:/xampp/htdocs/SBM/frontend/src/components/ui/MdModal.astro", void 0);

const $$MdSnackbarHost = createComponent(($$result, $$props, $$slots) => {
  return renderTemplate`${maybeRenderHead()}<div id="md-snackbar-host" class="md-snackbar-host" aria-live="polite" aria-atomic="true"></div> `;
}, "C:/xampp/htdocs/SBM/frontend/src/components/ui/MdSnackbarHost.astro", void 0);

const NAV_GROUPS = [
  {
    title: "Overview",
    items: [
      {
        id: "dashboard",
        label: "Dashboard",
        shortLabel: "Home",
        href: "/",
        icon: "◈",
        primaryMobile: true
      },
      {
        id: "reports",
        label: "Reports & Statements",
        shortLabel: "Reports",
        href: "/reports",
        icon: "📊",
        viewPerms: ["reports.operational.view", "reports.financial.view"]
      },
      {
        id: "assistant",
        label: "AI Report Assistant",
        shortLabel: "Assistant",
        href: "/assistant",
        icon: "✦",
        viewPerms: ["assistant.query"],
        writePerms: ["assistant.query"]
      }
    ]
  },
  {
    title: "Accounts & Khata",
    items: [
      {
        id: "accounts-dues",
        label: "Dues, Advances & WhatsApp",
        shortLabel: "Dues",
        href: "/accounts/dues",
        icon: "💬"
      },
      {
        id: "accounts-cashbook",
        label: "Daily Cashbook",
        shortLabel: "Cashbook",
        href: "/accounts/cashbook",
        icon: "📒"
      },
      {
        id: "invoicing",
        label: "GST Invoicing & GSTR-1",
        shortLabel: "GST Bills",
        href: "/invoicing",
        icon: "🧾"
      },
      {
        id: "royalty",
        label: "Mining Royalty & Passes",
        shortLabel: "Royalty",
        href: "/royalty",
        icon: "⛏️"
      }
    ]
  },
  {
    title: "Production & Stockyard",
    items: [
      {
        id: "production-shifts",
        label: "Crushing Shift Entry",
        shortLabel: "Shifts",
        href: "/production/shifts",
        icon: "⚙️"
      },
      {
        id: "production-downtime",
        label: "Machine Downtime",
        shortLabel: "Downtime",
        href: "/production/downtime",
        icon: "🔧"
      },
      {
        id: "quarry-blasting",
        label: "Quarry Blasting Register",
        shortLabel: "Blasting",
        href: "/quarry/blasting",
        icon: "💥"
      },
      {
        id: "inventory-stockyard",
        label: "Live Stockyard & Audit",
        shortLabel: "Stockyard",
        href: "/inventory/stockyard",
        icon: "🪨"
      }
    ]
  },
  {
    title: "Masters & Rates",
    items: [
      {
        id: "customers",
        label: "Customers",
        shortLabel: "Customers",
        href: "/masters/customers",
        icon: "👥",
        primaryMobile: true,
        viewPerms: ["master.view"],
        writePerms: ["master.manage"]
      },
      {
        id: "suppliers",
        label: "Suppliers",
        shortLabel: "Suppliers",
        href: "/masters/suppliers",
        icon: "🏭",
        viewPerms: ["master.view"],
        writePerms: ["master.manage"]
      },
      {
        id: "products",
        label: "Materials Master",
        shortLabel: "Materials",
        href: "/masters/materials",
        icon: "⬡",
        viewPerms: ["master.view"],
        writePerms: ["master.manage"]
      },
      {
        id: "rates",
        label: "Site-Wise Rate Cards",
        shortLabel: "Rate Cards",
        href: "/masters/rate-cards",
        icon: "₹",
        viewPerms: ["master.view", "rates.manage"],
        writePerms: ["rates.manage"]
      },
      {
        id: "vehicles-master",
        label: "Vehicles Master",
        shortLabel: "Vehicles",
        href: "/masters/vehicles",
        icon: "🚛",
        viewPerms: ["master.view"],
        writePerms: ["master.manage"]
      }
    ]
  },
  {
    title: "Crusher Operations & Sales",
    items: [
      {
        id: "quotations",
        label: "Quotations",
        shortLabel: "Quotes",
        href: "/commercial/quotations",
        icon: "📄",
        viewPerms: ["quotation.view"],
        writePerms: ["quotation.manage"]
      },
      {
        id: "bookings",
        label: "Customer Bookings",
        shortLabel: "Bookings",
        href: "/commercial/bookings",
        icon: "⛟",
        primaryMobile: true,
        viewPerms: ["booking.view"],
        writePerms: ["booking.manage", "booking.cancel"]
      },
      {
        id: "sales-orders",
        label: "Sales Orders",
        shortLabel: "Orders",
        href: "/commercial/sales-orders",
        icon: "📋",
        viewPerms: ["booking.view"],
        writePerms: ["booking.manage"]
      },
      {
        id: "advances",
        label: "Customer Advances",
        shortLabel: "Advances",
        href: "/commercial/advances",
        icon: "💳",
        viewPerms: ["advance.view"],
        writePerms: ["advance.create"]
      },
      {
        id: "weighbridge",
        label: "Weighbridge Console",
        shortLabel: "Weight",
        href: "/operations/weighbridge",
        icon: "⚖",
        viewPerms: ["weighbridge.view"],
        writePerms: ["weighbridge.operate", "weighbridge.void"]
      },
      {
        id: "dispatches",
        label: "Dispatches & Delivery",
        shortLabel: "Dispatch",
        href: "/operations/dispatches",
        icon: "🚚",
        viewPerms: ["dispatch.view"],
        writePerms: ["dispatch.create", "dispatch.deliver"]
      },
      {
        id: "fleet-master",
        label: "Vehicles & Drivers",
        shortLabel: "Fleet",
        href: "/operations/fleet",
        icon: "🪪",
        viewPerms: ["weighbridge.view", "dispatch.view", "machinery.view"],
        writePerms: ["master.manage", "machinery.manage", "weighbridge.operate"]
      },
      {
        id: "inventory",
        label: "Stock & Ledger",
        shortLabel: "Stock",
        href: "/inventory/stock",
        icon: "▣",
        viewPerms: ["inventory.view"],
        writePerms: ["production.manage"]
      },
      {
        id: "production",
        label: "Crusher Production",
        shortLabel: "Crusher",
        href: "/inventory/production",
        icon: "🪨",
        viewPerms: ["inventory.view", "production.manage"],
        writePerms: ["production.manage"]
      },
      {
        id: "adjustments",
        label: "Stock Adjustments",
        shortLabel: "Adjust",
        href: "/inventory/adjustments",
        icon: "±",
        viewPerms: ["stock.adjust.request", "stock.adjust.approve"],
        writePerms: ["stock.adjust.request", "stock.adjust.approve"]
      }
    ]
  },
  {
    title: "Finance & Compliance",
    items: [
      {
        id: "invoices",
        label: "Sales Invoices",
        shortLabel: "Invoices",
        href: "/finance/invoices",
        icon: "🧾",
        primaryMobile: true,
        viewPerms: ["invoice.view"],
        writePerms: ["invoice.create", "invoice.finalize", "invoice.credit_note"]
      },
      {
        id: "payments",
        label: "Payments & Allocations",
        shortLabel: "Payments",
        href: "/finance/payments",
        icon: "₹",
        viewPerms: ["payment.view"],
        writePerms: ["payment.record", "payment.allocate"]
      },
      {
        id: "supplier-bills",
        label: "Supplier Bills",
        shortLabel: "Bills",
        href: "/finance/bills",
        icon: "📑",
        viewPerms: ["supplier_bill.manage"],
        writePerms: ["supplier_bill.manage"]
      },
      {
        id: "outstanding",
        label: "Outstanding Balances",
        shortLabel: "Balances",
        href: "/finance/outstanding",
        icon: "⚖",
        viewPerms: ["invoice.view", "payment.view"]
      },
      {
        id: "compliance",
        label: "Compliance & Expiry",
        shortLabel: "Compliance",
        href: "/compliance/documents",
        icon: "✓",
        viewPerms: ["compliance.view"],
        writePerms: ["compliance.manage"]
      },
      {
        id: "notifications",
        label: "Notifications & Alerts",
        shortLabel: "Alerts",
        href: "/notifications",
        icon: "🔔",
        viewPerms: ["notifications.view"],
        writePerms: ["notifications.manage"]
      }
    ]
  },
  {
    title: "HR & Machinery",
    items: [
      {
        id: "hr-employees",
        label: "Employees & Labour",
        shortLabel: "Staff",
        href: "/hr/employees",
        icon: "👷",
        viewPerms: ["hr.view"],
        writePerms: ["hr.manage"]
      },
      {
        id: "hr-attendance",
        label: "Attendance Register",
        shortLabel: "Attend",
        href: "/hr/attendance",
        icon: "📅",
        viewPerms: ["hr.view", "attendance.mark"],
        writePerms: ["attendance.mark"]
      },
      {
        id: "hr-payroll",
        label: "Payroll & Wages",
        shortLabel: "Payroll",
        href: "/hr/payroll",
        icon: "💵",
        viewPerms: ["payroll.manage"],
        writePerms: ["payroll.manage"]
      },
      {
        id: "machinery-register",
        label: "Machinery Health",
        shortLabel: "Machines",
        href: "/machinery/register",
        icon: "🛠",
        viewPerms: ["machinery.view"],
        writePerms: ["machinery.manage"]
      },
      {
        id: "machinery-maint",
        label: "Maintenance Logs",
        shortLabel: "Maint",
        href: "/machinery/maintenance",
        icon: "🔧",
        viewPerms: ["machinery.view"],
        writePerms: ["machinery.manage"]
      },
      {
        id: "machinery-fuel",
        label: "Fuel & Trip Costs",
        shortLabel: "Fuel",
        href: "/machinery/fuel",
        icon: "⛽",
        viewPerms: ["machinery.view"],
        writePerms: ["machinery.manage"]
      }
    ]
  },
  {
    title: "Administration",
    items: [
      {
        id: "users",
        label: "Users & Access",
        shortLabel: "Users",
        href: "/settings/users",
        icon: "👤",
        viewPerms: ["user.manage"],
        writePerms: ["user.manage"]
      },
      {
        id: "roles",
        label: "Roles & Permissions",
        shortLabel: "Roles",
        href: "/settings/roles",
        icon: "🔑",
        viewPerms: ["user.manage"],
        writePerms: ["user.manage"]
      },
      {
        id: "general-settings",
        label: "Crusher Business Settings",
        shortLabel: "Settings",
        href: "/settings/general",
        icon: "☰",
        viewPerms: ["settings.manage"],
        writePerms: ["settings.manage"]
      }
    ]
  }
];
NAV_GROUPS.flatMap((g) => g.items);

var __freeze = Object.freeze;
var __defProp = Object.defineProperty;
var __template = (cooked, raw) => __freeze(__defProp(cooked, "raw", { value: __freeze(cooked.slice()) }));
var _a;
const $$Astro = createAstro();
const $$AppShell = createComponent(async ($$result, $$props, $$slots) => {
  const Astro2 = $$result.createAstro($$Astro, $$props, $$slots);
  Astro2.self = $$AppShell;
  const { title = "SBM Stone ERP", activeNav = "dashboard", requireAuth = true } = Astro2.props;
  const allItems = NAV_GROUPS.flatMap((g) => g.items);
  const railItems = allItems.slice(0, 6);
  const mobileItems = allItems.filter((item) => item.primaryMobile).slice(0, 4);
  const activeGroup = NAV_GROUPS.find((g) => g.items.some((i) => i.id === activeNav));
  const activeItem = activeGroup?.items.find((i) => i.id === activeNav);
  return renderTemplate(_a || (_a = __template(['<html lang="en" data-astro-cid-iv7lwsuo> <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><link rel="icon" type="image/svg+xml" href="/favicon.svg"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet"><title>', "</title><script>\n      (function () {\n        try {\n          var saved = window.localStorage.getItem('sbm-theme');\n          if (saved === 'light' || saved === 'dark') {\n            document.documentElement.setAttribute('data-theme', saved);\n          }\n        } catch (e) {}\n      })();\n    <\/script>", '</head> <body data-astro-cid-iv7lwsuo> <a class="skip-link" href="#main-content" data-astro-cid-iv7lwsuo>Skip to main content</a> <div class="erp-shell" data-astro-cid-iv7lwsuo> <div id="app-drawer-backdrop" class="drawer-backdrop" hidden data-astro-cid-iv7lwsuo></div> <!-- Dark Pine Sidebar (Persistent on Desktop, Slide-over Drawer on Mobile/Tablet) --> <aside id="app-nav-drawer" class="nav-drawer" data-open="false" aria-label="Primary navigation" data-astro-cid-iv7lwsuo> <div class="sidebar-brand" data-astro-cid-iv7lwsuo> <a href="/" class="brand-link" data-astro-cid-iv7lwsuo> <span class="brand-emblem" aria-hidden="true" data-astro-cid-iv7lwsuo> <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true" data-astro-cid-iv7lwsuo> <path d="M5 17C5 10.5 10 5 18 4c0 8-4.5 14-11 14-0.7 0-1.4-0.1-2-0.3Z" fill="currentColor" data-astro-cid-iv7lwsuo></path> </svg> </span> <span class="brand-text" data-astro-cid-iv7lwsuo> <strong data-astro-cid-iv7lwsuo>SBM Stone</strong> <small data-astro-cid-iv7lwsuo>Crusher ERP</small> </span> </a> <button id="nav-drawer-close" type="button" class="sidebar-close-btn" aria-label="Close navigation menu" data-astro-cid-iv7lwsuo>\n\u2715\n</button> </div> <div class="sidebar-search-wrap" data-astro-cid-iv7lwsuo> <input id="sidebar-nav-search" type="search" class="sidebar-search-input" placeholder="Quick find (Press /)..." aria-label="Filter navigation modules" autocomplete="off" data-astro-cid-iv7lwsuo> </div> <nav class="nav-drawer__scroll" data-astro-cid-iv7lwsuo> <p id="sidebar-nav-empty" class="sidebar-nav-empty" hidden data-astro-cid-iv7lwsuo>No matching modules</p> ', ' </nav> <div class="nav-drawer__footer" data-astro-cid-iv7lwsuo> <p class="nav-group__title" style="margin:0 0 8px 0;" data-astro-cid-iv7lwsuo>User Account</p> <div class="drawer-user" data-astro-cid-iv7lwsuo> <div class="drawer-user__identity" data-astro-cid-iv7lwsuo> <span id="shell-user-avatar" class="drawer-user__avatar" aria-hidden="true" data-astro-cid-iv7lwsuo>S</span> <div class="drawer-user__meta" data-astro-cid-iv7lwsuo> <strong id="shell-user-name" class="drawer-user__name" data-astro-cid-iv7lwsuo>Guest Session</strong> <span id="shell-user-role" class="drawer-user__role" data-astro-cid-iv7lwsuo>#SBM-MAIN</span> </div> </div> <button id="logout-btn" type="button" class="drawer-logout" hidden data-astro-cid-iv7lwsuo>\nLogout\n</button> </div> </div> </aside> <!-- Tablet Navigation Rail --> <nav class="nav-rail" aria-label="Tablet navigation rail" data-astro-cid-iv7lwsuo> <a href="/" class="rail-brand" aria-label="SBM Stone Home" data-astro-cid-iv7lwsuo>S</a> ', ' </nav> <!-- Floating Rounded Canvas Panel --> <div class="shell-canvas" data-astro-cid-iv7lwsuo> <header class="top-bar" data-astro-cid-iv7lwsuo> <div class="top-bar__left" data-astro-cid-iv7lwsuo> <button id="nav-menu-btn" type="button" class="icon-btn top-bar__menu-btn" aria-label="Open navigation menu" aria-controls="app-nav-drawer" aria-expanded="false" data-astro-cid-iv7lwsuo>\n\u2630\n</button> <a href="/" class="mobile-brand-chip" data-astro-cid-iv7lwsuo> <span class="brand-emblem brand-emblem--sm" aria-hidden="true" data-astro-cid-iv7lwsuo>S</span> <strong data-astro-cid-iv7lwsuo>SBM Stone</strong> </a> ', ' </div> <div class="top-bar__right" data-astro-cid-iv7lwsuo> <a id="notif-bell-link" href="/notifications" class="util-pill" aria-label="Notifications and reminders" data-astro-cid-iv7lwsuo> <span aria-hidden="true" data-astro-cid-iv7lwsuo>\u{1F514}</span> <span id="notif-unread-count" data-astro-cid-iv7lwsuo>0</span> </a> <button id="theme-toggle-btn" type="button" class="theme-btn" aria-pressed="false" aria-label="Toggle color theme" data-astro-cid-iv7lwsuo> <span aria-hidden="true" data-astro-cid-iv7lwsuo>\u25D0</span> <span data-theme-label data-astro-cid-iv7lwsuo>Dark Mode</span> </button> </div> </header> <main id="main-content" class="shell-main" tabindex="-1" data-astro-cid-iv7lwsuo> <div class="shell-main__inner" data-astro-cid-iv7lwsuo> ', ' </div> </main> </div> <!-- Mobile Bottom Navigation --> <nav class="bottom-nav" aria-label="Mobile navigation" data-astro-cid-iv7lwsuo> ', " </nav> </div> ", " ", " <script>(function(){", "\n      window.__SBM_REQUIRE_AUTH__ = requireAuth;\n    })();<\/script> ", " </body> </html> "])), title, renderHead(), NAV_GROUPS.map((group) => renderTemplate`<div class="nav-group" data-astro-cid-iv7lwsuo> <p class="nav-group__title" data-astro-cid-iv7lwsuo>${group.title}</p> <ul class="nav-list" data-astro-cid-iv7lwsuo> ${group.items.map((item) => {
    const isActive = item.id === activeNav;
    return renderTemplate`<li data-astro-cid-iv7lwsuo> <a${addAttribute(item.href, "href")}${addAttribute(["nav-link", isActive && "nav-link--active", item.planned && "nav-link--planned"], "class:list")}${addAttribute((item.viewPerms ?? []).join(","), "data-view-perms")}${addAttribute(isActive ? "page" : void 0, "aria-current")} data-astro-cid-iv7lwsuo> <span class="nav-link__icon" aria-hidden="true" data-astro-cid-iv7lwsuo>${item.icon}</span> <span class="nav-link__text" data-astro-cid-iv7lwsuo>${item.label}</span> ${item.phaseBadge && renderTemplate`<span class="nav-link__badge" data-astro-cid-iv7lwsuo>${item.phaseBadge}</span>`} </a> </li>`;
  })} </ul> </div>`), railItems.map((item) => {
    const isActive = item.id === activeNav;
    return renderTemplate`<a${addAttribute(item.href, "href")}${addAttribute(["rail-item", isActive && "rail-item--active"], "class:list")}${addAttribute((item.viewPerms ?? []).join(","), "data-view-perms")}${addAttribute(isActive ? "page" : void 0, "aria-current")} data-astro-cid-iv7lwsuo> <span class="rail-item__pill" aria-hidden="true" data-astro-cid-iv7lwsuo>${item.icon}</span> <span class="rail-item__label" data-astro-cid-iv7lwsuo>${item.shortLabel}</span> </a>`;
  }), activeGroup && activeItem && renderTemplate`<nav class="top-crumb" aria-label="Current section" data-astro-cid-iv7lwsuo> <span data-astro-cid-iv7lwsuo>${activeGroup.title}</span> <span class="top-crumb__sep" aria-hidden="true" data-astro-cid-iv7lwsuo>/</span> <strong data-astro-cid-iv7lwsuo>${activeItem.label}</strong> </nav>`, renderSlot($$result, $$slots["default"]), mobileItems.map((item) => {
    const isActive = item.id === activeNav;
    return renderTemplate`<a${addAttribute(item.href, "href")}${addAttribute(["bottom-nav__item", isActive && "bottom-nav__item--active"], "class:list")}${addAttribute((item.viewPerms ?? []).join(","), "data-view-perms")}${addAttribute(isActive ? "page" : void 0, "aria-current")} data-astro-cid-iv7lwsuo> <span class="bottom-nav__pill" aria-hidden="true" data-astro-cid-iv7lwsuo>${item.icon}</span> <span class="bottom-nav__label" data-astro-cid-iv7lwsuo>${item.shortLabel}</span> </a>`;
  }), renderComponent($$result, "MdModal", $$MdModal, { "id": "context-switcher-modal", "title": "Active Company & Plant", "data-astro-cid-iv7lwsuo": true }, { "default": async ($$result2) => renderTemplate` <div class="md-stack" data-astro-cid-iv7lwsuo> <div class="ctx-field" data-astro-cid-iv7lwsuo> <label for="ctx-company-select" data-astro-cid-iv7lwsuo>Company</label> <select id="ctx-company-select" class="ctx-select" data-astro-cid-iv7lwsuo></select> </div> <div class="ctx-field" data-astro-cid-iv7lwsuo> <label for="ctx-plant-select" data-astro-cid-iv7lwsuo>Plant</label> <select id="ctx-plant-select" class="ctx-select" data-astro-cid-iv7lwsuo></select> </div> </div>  `, "footer": async ($$result2) => renderTemplate`<div data-astro-cid-iv7lwsuo> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "context-switcher-modal" }, "data-astro-cid-iv7lwsuo": true }, { "default": async ($$result3) => renderTemplate`
Cancel
` })} ${renderComponent($$result2, "MdButton", $$MdButton, { "id": "ctx-apply-btn", "variant": "filled", "data-astro-cid-iv7lwsuo": true }, { "default": async ($$result3) => renderTemplate`
Apply Context
` })} </div>` }), renderComponent($$result, "MdSnackbarHost", $$MdSnackbarHost, { "data-astro-cid-iv7lwsuo": true }), defineScriptVars({ requireAuth }), renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/layouts/AppShell.astro?astro&type=script&index=0&lang.ts"));
}, "C:/xampp/htdocs/SBM/frontend/src/layouts/AppShell.astro", void 0);

export { $$AppShell as $, $$MdButton as a, $$MdModal as b };
