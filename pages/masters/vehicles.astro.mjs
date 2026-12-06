import { c as createComponent, r as renderComponent, a as renderTemplate, m as maybeRenderHead, d as addAttribute, b as renderScript } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$IndustrialLayout } from '../../chunks/IndustrialLayout_C2vXyyvg.mjs';
export { renderers } from '../../renderers.mjs';

const $$Vehicles = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Vehicles & Fleet Directory | SBM Stone Crusher ERP", "showNav": true, "activeNav": "dashboard" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"> <div> <a href="/dashboard" class="text-xs font-semibold text-[#0066CC] hover:underline">&larr; Back to Dashboard</a> <h1 class="mt-1 text-2xl font-bold text-slate-900">Vehicles &amp; Fleet Directory</h1> <p class="text-sm text-slate-500">Tippers, hyvas, tare weights, drivers, and RC/Insurance/Fitness expiry tracking.</p> </div> <a href="/masters/vehicles/new" class="rounded-lg bg-[#0066CC] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0052A3]">
+ Add Vehicle
</a> </div> <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between"> <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Ownership Filter"> ${[
    { key: "", label: "All" },
    { key: "OWNED", label: "Owned" },
    { key: "HIRED", label: "Hired" },
    { key: "CUSTOMER", label: "Customer" }
  ].map((t, idx) => renderTemplate`<button type="button"${addAttribute(t.key, "data-owner-filter")}${addAttribute(`veh-tab cursor-pointer rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-colors ${idx === 0 ? "bg-[#004799] text-white shadow-sm" : "bg-slate-100 text-slate-700 hover:bg-slate-200"}`, "class")}> ${t.label} </button>`)} <span id="veh-count-badge" class="ml-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Loading...</span> </div> <input id="veh-search" type="search" placeholder="Search reg no, driver, transporter..." class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0066CC] focus:bg-white focus:outline-none sm:w-72"> </div> <div id="veh-alert" class="hidden rounded-xl border px-4 py-3 text-sm font-medium"></div> <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm"> <table class="w-full text-left text-sm"> <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500"> <tr> <th class="px-4 py-3.5">Vehicle</th> <th class="px-4 py-3.5">Ownership</th> <th class="px-4 py-3.5 text-right">Tare / Cap (MT)</th> <th class="px-4 py-3.5">Driver</th> <th class="px-4 py-3.5">Next Expiry</th> <th class="px-4 py-3.5 text-right">Actions</th> </tr> </thead> <tbody id="veh-tbody" class="divide-y divide-slate-200"> <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Loading vehicles...</td></tr> </tbody> </table> </div> </div> ${renderScript($$result2, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/vehicles.astro?astro&type=script&index=0&lang.ts")} ` })}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/vehicles.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/masters/vehicles.astro";
const $$url = "/SBM/masters/vehicles";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Vehicles,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
