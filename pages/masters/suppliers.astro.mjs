import { c as createComponent, r as renderComponent, a as renderTemplate, m as maybeRenderHead, d as addAttribute, b as renderScript } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$IndustrialLayout } from '../../chunks/IndustrialLayout_C2vXyyvg.mjs';
export { renderers } from '../../renderers.mjs';

const $$Suppliers = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Suppliers Directory | SBM Stone Crusher ERP", "showNav": true, "activeNav": "dashboard" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"> <div> <a href="/dashboard" class="text-xs font-semibold text-[#0066CC] hover:underline">&larr; Back to Dashboard</a> <h1 class="mt-1 text-2xl font-bold text-slate-900">Suppliers &amp; Vendors</h1> <p class="text-sm text-slate-500">Boulder quarries, diesel pumps, spare parts vendors, and transporters.</p> </div> <a href="/masters/suppliers/new" class="rounded-lg bg-[#0066CC] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0052A3]">
+ Add Supplier
</a> </div> <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between"> <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Supplier Category Filter"> ${[
    { key: "", label: "All" },
    { key: "Boulder / Quarry", label: "Boulder / Quarry" },
    { key: "Diesel", label: "Diesel" },
    { key: "Spare Parts", label: "Spare Parts" },
    { key: "Transporter", label: "Transporter" }
  ].map((t, idx) => renderTemplate`<button type="button"${addAttribute(t.key, "data-cat-filter")}${addAttribute(`sup-tab cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors ${idx === 0 ? "bg-[#004799] text-white shadow-sm" : "bg-slate-100 text-slate-700 hover:bg-slate-200"}`, "class")}> ${t.label} </button>`)} <span id="sup-count-badge" class="ml-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Loading...</span> </div> <input id="sup-search" type="search" placeholder="Search supplier, category, mobile, GSTIN..." class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0066CC] focus:bg-white focus:outline-none sm:w-72"> </div> <div id="sup-alert" class="hidden rounded-xl border px-4 py-3 text-sm font-medium"></div> <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm"> <table class="w-full text-left text-sm"> <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500"> <tr> <th class="px-4 py-3.5">Supplier</th> <th class="px-4 py-3.5">Category</th> <th class="px-4 py-3.5">Mobile &amp; Email</th> <th class="px-4 py-3.5">GSTIN &amp; Terms</th> <th class="px-4 py-3.5 text-right">Opening Bal</th> <th class="px-4 py-3.5 text-right">Actions</th> </tr> </thead> <tbody id="sup-tbody" class="divide-y divide-slate-200"> <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Loading suppliers...</td></tr> </tbody> </table> </div> </div> ${renderScript($$result2, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/suppliers.astro?astro&type=script&index=0&lang.ts")} ` })}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/suppliers.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/masters/suppliers.astro";
const $$url = "/SBM/masters/suppliers";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Suppliers,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
