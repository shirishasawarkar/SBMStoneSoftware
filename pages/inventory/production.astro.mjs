import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Production = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Crusher Production \u2014 SBM Stone ERP", "activeNav": "production" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Crusher Production Batches</h1> <p>Consume raw boulder stock and credit multi-size crushed aggregate outputs with yield %.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "prod-modal" } }, { "default": async ($$result3) => renderTemplate`Post Production Batch` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Production Run History" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Production Runs</caption> <thead> <tr> <th scope="col">Batch #</th> <th scope="col">Shift Date</th> <th scope="col">Shift</th> <th scope="col">Input Material</th> <th scope="col" class="md-table__num">Consumed</th> <th scope="col" class="md-table__num">Hours</th> <th scope="col">Outputs</th> </tr> </thead> <tbody id="prod-tbody"> <tr><td colspan="7" class="md-table__empty">Loading production batches...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "prod-modal", "title": "Post Crusher Production Batch" }, { "default": async ($$result3) => renderTemplate` <form id="prod-form" class="md-stack"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr-date", "name": "shift_date", "label": "Shift Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr-shift", "name": "shift_code", "label": "Shift", "value": "DAY", "required": true })} <div class="ctx-field"> <label for="pr-in-prod">Raw Input Material</label> <select id="pr-in-prod" name="input_product_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr-in-qty", "name": "input_consumed_qty", "label": "Input Consumed Qty", "type": "number", "step": "0.001", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr-hrs", "name": "running_hours", "label": "Running Hours", "type": "number", "step": "0.1", "value": "8.0", "numeric": true })} <div class="ctx-field"> <label for="pr-out-prod">Primary Output Aggregate</label> <select id="pr-out-prod" name="output_product_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr-out-qty", "name": "output_qty", "label": "Output Quantity", "type": "number", "step": "0.001", "required": true, "numeric": true })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "prod-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "pr-post-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Post Batch` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/inventory/production.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/inventory/production.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/inventory/production.astro";
const $$url = "/SBM/inventory/production";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Production,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
