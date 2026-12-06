import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Register = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Machinery Health \u2014 SBM Stone ERP", "activeNav": "machinery-register" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Plant Machinery &amp; Hour-Meter Registry</h1> <p>Track crushers, vibrating screens, loaders, excavators, and DG sets with monotonic hour meters.</p> </div> <div class="md-row"> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "tonal", "dataAttributes": { "modal-open": "meter-modal" } }, { "default": async ($$result3) => renderTemplate`Update Hour Meter` })} ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "mach-modal" } }, { "default": async ($$result3) => renderTemplate`Add Machinery` })} </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Machinery Health Board" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Machinery Health</caption> <thead> <tr> <th scope="col">Code</th> <th scope="col">Name</th> <th scope="col">Category</th> <th scope="col">Make / Model</th> <th scope="col" class="md-table__num">Hour Meter</th> <th scope="col">Status</th> </tr> </thead> <tbody id="mach-tbody"> <tr><td colspan="6" class="md-table__empty">Loading machinery...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "mach-modal", "title": "Register Plant Machinery" }, { "default": async ($$result3) => renderTemplate` <form id="mach-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "m_code", "name": "machine_code", "label": "Machine Code", "required": true, "placeholder": "JAW-01" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "m_name", "name": "name", "label": "Machine Name", "required": true, "placeholder": "Primary Jaw Crusher" })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "m_cat", "name": "category", "label": "Category", "value": "JAW_CRUSHER", "options": [
    { value: "JAW_CRUSHER", label: "JAW_CRUSHER" },
    { value: "CONE_CRUSHER", label: "CONE_CRUSHER" },
    { value: "VSI", label: "VSI" },
    { value: "VIBRATING_SCREEN", label: "VIBRATING_SCREEN" },
    { value: "EXCAVATOR", label: "EXCAVATOR" },
    { value: "LOADER", label: "LOADER" },
    { value: "DG_SET", label: "DG_SET" },
    { value: "OTHER", label: "OTHER" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "m_mm", "name": "make_model", "label": "Make / Model" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "m_sn", "name": "serial_number", "label": "Serial Number" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "m_hm", "name": "hour_meter_reading", "label": "Initial Hour Meter", "type": "number", "step": "0.01", "value": "0.00" })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Save Machinery` })} </div> </form> ` })} ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "meter-modal", "title": "Update Hour Meter & Status" }, { "default": async ($$result3) => renderTemplate` <form id="meter-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "um_id", "name": "machinery_id", "label": "Machine", "required": true, "options": [{ value: "", label: "Select machine..." }] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "um_hm", "name": "hour_meter_reading", "label": "New Hour Meter Reading", "type": "number", "step": "0.01", "required": true })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "um_status", "name": "status", "label": "Operational Status", "value": "OPERATIONAL", "options": [
    { value: "OPERATIONAL", label: "OPERATIONAL" },
    { value: "MAINTENANCE", label: "MAINTENANCE" },
    { value: "DOWN", label: "DOWN" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "um_reason", "name": "override_reason", "label": "Override Reason (only if meter regressed)" })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Update Meter` })} </div> </form> ` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/machinery/register.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/machinery/register.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/machinery/register.astro";
const $$url = "/SBM/machinery/register";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Register,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
