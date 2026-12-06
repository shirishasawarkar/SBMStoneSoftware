import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Fuel = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Fuel & Fleet Trip Costs \u2014 SBM Stone ERP", "activeNav": "machinery-fuel" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Fuel &amp; Fleet Operating Costs</h1> <p>Log diesel/lubricant issues and transport trip costs against plant vehicles and machinery.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "fuel-modal" } }, { "default": async ($$result3) => renderTemplate`Log Fuel / Trip` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Fuel & Trip Expense Ledger" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Fuel and Trip Costs</caption> <thead> <tr> <th scope="col">Date</th> <th scope="col">Asset</th> <th scope="col">Fuel Type</th> <th scope="col" class="md-table__num">Liters</th> <th scope="col" class="md-table__num">Rate/L</th> <th scope="col" class="md-table__num">Fuel Cost</th> <th scope="col" class="md-table__num">Trip Cost</th> <th scope="col" class="md-table__num">Total</th> </tr> </thead> <tbody id="fuel-tbody"> <tr><td colspan="8" class="md-table__empty">Loading fuel logs...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "fuel-modal", "title": "Log Fuel Issue & Trip Cost" }, { "default": async ($$result3) => renderTemplate` <form id="fuel-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "fl_veh", "name": "vehicle_id", "label": "Vehicle (optional)", "options": [{ value: "", label: "None" }] })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "fl_mach", "name": "machinery_id", "label": "Machinery (optional)", "options": [{ value: "", label: "None" }] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "fl_date", "name": "log_date", "label": "Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "fl_type", "name": "fuel_type", "label": "Fuel Type", "value": "DIESEL", "options": [
    { value: "DIESEL", label: "DIESEL" },
    { value: "PETROL", label: "PETROL" },
    { value: "LUBRICANT", label: "LUBRICANT" },
    { value: "OTHER", label: "OTHER" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "fl_lit", "name": "liters", "label": "Quantity (Liters)", "type": "number", "step": "0.001", "required": true, "placeholder": "50.000" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "fl_rate", "name": "rate_rupees", "label": "Rate / Liter (\u20B9)", "type": "number", "step": "0.01", "required": true, "placeholder": "96.50" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "fl_tcost", "name": "trip_cost_rupees", "label": "Trip Toll / Allowance (\u20B9)", "type": "number", "step": "0.01", "value": "0.00" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "fl_tref", "name": "trip_reference", "label": "Trip Reference" })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Save Fuel Log` })} </div> </form> ` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/machinery/fuel.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/machinery/fuel.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/machinery/fuel.astro";
const $$url = "/SBM/machinery/fuel";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Fuel,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
