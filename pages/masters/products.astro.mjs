import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Products = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Products & Aggregates \u2014 SBM Stone ERP", "activeNav": "products" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Products &amp; Aggregates</h1> <p>Configure raw boulders, crushed aggregate sizes, HSN codes, and GST rates.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "product-modal" } }, { "default": async ($$result3) => renderTemplate`New Product` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Material Catalog" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Products</caption> <thead> <tr> <th scope="col">SKU</th> <th scope="col">Name</th> <th scope="col">Category</th> <th scope="col">HSN</th> <th scope="col">Unit</th> <th scope="col" class="md-table__num">GST %</th> </tr> </thead> <tbody id="products-tbody"> <tr><td colspan="6" class="md-table__empty">Loading products...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "product-modal", "title": "Create Product" }, { "default": async ($$result3) => renderTemplate` <form id="product-form" class="md-stack"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr-sku", "name": "sku", "label": "SKU", "required": true, "placeholder": "AGG-40" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr-name", "name": "name", "label": "Product Name", "required": true, "placeholder": "40mm Aggregate" })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "pr-cat", "name": "category", "label": "Category", "options": [
    { value: "FINISHED_GOOD", label: "Finished Aggregate" },
    { value: "RAW_MATERIAL", label: "Raw Material (Boulder)" },
    { value: "BYPRODUCT", label: "Byproduct (Dust)" }
  ], "value": "FINISHED_GOOD" })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "pr-unit", "name": "default_unit", "label": "Default Billing Unit", "options": [
    { value: "MT", label: "Metric Ton (MT)" },
    { value: "CUM", label: "Cubic Meter (CUM)" },
    { value: "CFT", label: "Cubic Feet (CFT)" },
    { value: "KG", label: "Kilograms (KG)" }
  ], "value": "MT" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr-hsn", "name": "hsn_code", "label": "HSN Code", "placeholder": "25171010" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr-gst", "name": "gst_percent", "label": "GST (%)", "type": "number", "step": "0.01", "value": "5", "numeric": true })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "product-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "pr-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Product` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/products.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/products.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/masters/products.astro";
const $$url = "/SBM/masters/products";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Products,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
