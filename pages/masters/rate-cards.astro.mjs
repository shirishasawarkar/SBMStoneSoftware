import { c as createComponent, r as renderComponent, a as renderTemplate, m as maybeRenderHead, b as renderScript } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$IndustrialLayout } from '../../chunks/IndustrialLayout_C2vXyyvg.mjs';
export { renderers } from '../../renderers.mjs';

const $$RateCards = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Site-Wise Rate Cards | SBM Stone Crusher ERP", "showNav": true, "activeNav": "dashboard" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <!-- Header --> <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"> <div> <a href="/dashboard" class="text-xs font-semibold text-[#0066CC] hover:underline">&larr; Back to Dashboard</a> <h1 class="mt-1 text-2xl font-bold text-slate-900">Site-Wise Rate Cards</h1> <p class="text-sm text-slate-500">Configure customer &amp; delivery-site aggregate rates (Material + Transport + Royalty) for instant dispatch billing.</p> </div> <div class="flex flex-wrap gap-2.5"> <a href="/masters/materials" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
Materials Master
</a> <a href="/masters/customers" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
Customers
</a> </div> </div> <!-- Customer & Site Selector Card --> <div class="grid grid-cols-1 gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-3"> <div> <label for="rc-customer" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">1. Select Customer</label> <select id="rc-customer" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#0066CC] focus:bg-white focus:outline-none"> <option value="">-- Select Customer --</option> </select> </div> <div> <label for="rc-site" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">2. Select Delivery Site</label> <select id="rc-site" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#0066CC] focus:bg-white focus:outline-none"> <option value="">All Sites Default (Customer Base Rate)</option> </select> </div> <div> <label for="rc-effective" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">3. Effective From</label> <input id="rc-effective" type="date" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#0066CC] focus:bg-white focus:outline-none"> </div> </div> <div id="rc-alert" class="hidden rounded-xl border px-4 py-3 text-sm font-medium"></div> <!-- Editable Rate Matrix --> <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm"> <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4"> <div> <h2 class="text-base font-bold text-slate-900">Finished Aggregates Rate Matrix</h2> <p id="rc-scope-note" class="text-xs text-slate-500">Select a customer above to load or edit their rate matrix.</p> </div> <button id="btn-save-rates" type="button" disabled class="cursor-pointer rounded-lg bg-[#0066CC] px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0052A3] disabled:cursor-not-allowed disabled:opacity-50">
Save All Rates
</button> </div> <table class="w-full text-left text-sm"> <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500"> <tr> <th class="px-4 py-3">Aggregate / Material</th> <th class="px-4 py-3">Billing Unit</th> <th class="px-4 py-3 text-right">Material Rate (₹)</th> <th class="px-4 py-3 text-right">Transport Rate (₹)</th> <th class="px-4 py-3 text-right">Royalty Rate (₹)</th> <th class="px-4 py-3 text-right">Total Rate / Unit</th> </tr> </thead> <tbody id="rc-tbody" class="divide-y divide-slate-200"> <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Select a customer to edit rates.</td></tr> </tbody> </table> </div> </div> ${renderScript($$result2, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/rate-cards.astro?astro&type=script&index=0&lang.ts")} ` })}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/rate-cards.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/masters/rate-cards.astro";
const $$url = "/SBM/masters/rate-cards";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$RateCards,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
