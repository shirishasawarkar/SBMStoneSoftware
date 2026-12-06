import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Plants = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Plants \u2014 SBM Stone ERP", "activeNav": "plants" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Crusher Plants</h1> <p>Manage stone crusher sites and weighbridge units for the active company.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "plant-modal" } }, { "default": async ($$result3) => renderTemplate`New Plant` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Active Company Plants" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Plants</caption> <thead> <tr> <th scope="col">Code</th> <th scope="col">Plant Name</th> <th scope="col">State</th> <th scope="col">Weighbridge Unit</th> <th scope="col">Address</th> </tr> </thead> <tbody id="plants-tbody"> <tr><td colspan="5" class="md-table__empty">Loading plants...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "plant-modal", "title": "Add Crusher Plant" }, { "default": async ($$result3) => renderTemplate` <form id="plant-form" class="md-stack"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pl-code", "name": "code", "label": "Plant Code", "required": true, "placeholder": "PLT-03" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pl-name", "name": "name", "label": "Plant Name", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pl-state", "name": "state_code", "label": "State Code (GST)", "placeholder": "36" })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "pl-unit", "name": "weighbridge_unit", "label": "Weighbridge Unit", "options": [
    { value: "KG", label: "Kilograms (KG)" },
    { value: "MT", label: "Metric Tons (MT)" }
  ], "value": "KG" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pl-addr", "name": "location_address", "label": "Location Address" })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "plant-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "pl-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Plant` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/plants.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/plants.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/settings/plants.astro";
const $$url = "/SBM/settings/plants";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Plants,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
