import { c as createComponent, r as renderComponent, a as renderTemplate, m as maybeRenderHead, b as renderScript } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$IndustrialLayout } from '../../chunks/IndustrialLayout_C2vXyyvg.mjs';
export { renderers } from '../../renderers.mjs';

const $$Customers = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Customers Directory | SBM Stone Crusher ERP", "showNav": true, "activeNav": "dashboard" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <!-- Top Header --> <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"> <div> <a href="/dashboard" class="text-xs font-semibold text-[#0066CC] hover:underline">&larr; Back to Dashboard</a> <h1 class="mt-1 text-2xl font-bold text-slate-900">Customers &amp; Contractors</h1> <p class="text-sm text-slate-500">Manage credit limits, GSTINs, WhatsApp opt-in, and delivery sites.</p> </div> <div class="flex flex-wrap items-center gap-2.5"> <a href="/accounts/dues" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
Dues &amp; WhatsApp
</a> <a href="/masters/customers/new" class="rounded-lg bg-[#0066CC] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0052A3]">
+ Add Customer
</a> </div> </div> <!-- Search Bar --> <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between"> <p id="cust-count-badge" class="text-xs font-semibold uppercase tracking-wider text-slate-500">Loading customers...</p> <input id="cust-search" type="search" placeholder="Search by name, mobile, or GSTIN..." class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0066CC] focus:bg-white focus:outline-none sm:w-72"> </div> <div id="cust-alert" class="hidden rounded-xl border px-4 py-3 text-sm font-medium"></div> <!-- Directory Table --> <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm"> <table class="w-full text-left text-sm"> <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500"> <tr> <th class="px-4 py-3.5">Customer</th> <th class="px-4 py-3.5">Mobile / WhatsApp</th> <th class="px-4 py-3.5">GSTIN &amp; Terms</th> <th class="px-4 py-3.5 text-right">Credit Limit</th> <th class="px-4 py-3.5 text-center">Sites</th> <th class="px-4 py-3.5 text-right">Actions</th> </tr> </thead> <tbody id="cust-tbody" class="divide-y divide-slate-200"> <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Loading customers...</td></tr> </tbody> </table> </div> </div> ${renderScript($$result2, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/customers.astro?astro&type=script&index=0&lang.ts")} ` })}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/customers.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/masters/customers.astro";
const $$url = "/SBM/masters/customers";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Customers,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
