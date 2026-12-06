import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Fleet = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Vehicles & Drivers \u2014 SBM Stone ERP", "activeNav": "fleet-master" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Vehicles &amp; Drivers</h1> <p>Manage owned, hired, and customer trucks alongside driver license records.</p> </div> <div class="md-row"> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "tonal", "dataAttributes": { "modal-open": "driver-modal" } }, { "default": async ($$result3) => renderTemplate`New Driver` })} ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "vehicle-modal" } }, { "default": async ($$result3) => renderTemplate`New Vehicle` })} </div> </section> <div class="md-grid"> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Vehicles" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Vehicles</caption> <thead> <tr> <th scope="col">Registration #</th> <th scope="col">Ownership</th> <th scope="col">Type</th> <th scope="col" class="md-table__num">Default Tare (kg)</th> </tr> </thead> <tbody id="vehicles-tbody"> <tr><td colspan="4" class="md-table__empty">Loading vehicles...</td></tr> </tbody> </table> </div> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Drivers" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Drivers</caption> <thead> <tr> <th scope="col">Name</th> <th scope="col">Phone</th> <th scope="col">License #</th> <th scope="col">Expiry</th> </tr> </thead> <tbody id="drivers-tbody"> <tr><td colspan="4" class="md-table__empty">Loading drivers...</td></tr> </tbody> </table> </div> ` })} </div> </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "vehicle-modal", "title": "Register Vehicle" }, { "default": async ($$result3) => renderTemplate` <form id="vehicle-form" class="md-stack"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "vh-reg", "name": "registration_no", "label": "Registration Number", "required": true, "placeholder": "TS09AB1234" })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "vh-own", "name": "ownership_type", "label": "Ownership", "options": [
    { value: "CUSTOMER", label: "Customer Truck" },
    { value: "OWNED", label: "Company Owned" },
    { value: "HIRED", label: "Hired Fleet" }
  ], "value": "CUSTOMER" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "vh-type", "name": "vehicle_type", "label": "Vehicle Type", "placeholder": "12-Wheeler Tipper" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "vh-tare", "name": "default_tare_kg", "label": "Default Tare (kg)", "type": "number", "value": "0", "numeric": true })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "vehicle-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "vh-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Vehicle` })} </div>` })} ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "driver-modal", "title": "Register Driver" }, { "default": async ($$result3) => renderTemplate` <form id="driver-form" class="md-stack"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "dr-name", "name": "full_name", "label": "Full Name", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "dr-phone", "name": "phone", "label": "Phone" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "dr-lic", "name": "license_no", "label": "License Number" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "dr-exp", "name": "license_expiry", "label": "License Expiry", "type": "date" })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "driver-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "dr-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Driver` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/operations/fleet.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/operations/fleet.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/operations/fleet.astro";
const $$url = "/SBM/operations/fleet";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Fleet,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
