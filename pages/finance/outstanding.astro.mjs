import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
export { renderers } from '../../renderers.mjs';

const $$Outstanding = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Outstanding Balances \u2014 SBM Stone ERP", "activeNav": "outstanding" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Customer &amp; Supplier Outstanding</h1> <p>Derived live from finalized invoices, credit/debit notes, receipts, allocations, and separate advance liabilities.</p> </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Customer Receivables & Advance Liabilities" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Customer Outstanding</caption> <thead> <tr> <th scope="col">Code</th> <th scope="col">Customer</th> <th scope="col" class="md-table__num">Finalized Invoices</th> <th scope="col" class="md-table__num">Credit Notes</th> <th scope="col" class="md-table__num">Settled</th> <th scope="col" class="md-table__num">Invoice Receivable</th> <th scope="col" class="md-table__num">Advance Liability</th> </tr> </thead> <tbody id="cust-out-tbody"> <tr><td colspan="7" class="md-table__empty">Loading customer balances...</td></tr> </tbody> </table> </div> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Supplier Payables" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Supplier Outstanding</caption> <thead> <tr> <th scope="col">Code</th> <th scope="col">Supplier</th> <th scope="col" class="md-table__num">Billed</th> <th scope="col" class="md-table__num">Paid</th> <th scope="col" class="md-table__num">Net Payable</th> </tr> </thead> <tbody id="sup-out-tbody"> <tr><td colspan="5" class="md-table__empty">Loading supplier balances...</td></tr> </tbody> </table> </div> ` })} </div> ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/finance/outstanding.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/finance/outstanding.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/finance/outstanding.astro";
const $$url = "/SBM/finance/outstanding";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Outstanding,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
