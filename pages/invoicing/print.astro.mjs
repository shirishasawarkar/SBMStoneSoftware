import { c as createComponent, e as renderHead, b as renderScript, a as renderTemplate } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import 'clsx';
/* empty css                                    */
export { renderers } from '../../renderers.mjs';

const $$Print = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`<html lang="en" data-astro-cid-5ppa6pha> <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>GST Tax Invoice</title>${renderHead()}</head> <body data-astro-cid-5ppa6pha> <div class="no-print" data-astro-cid-5ppa6pha> <a href="/SBM/invoicing" class="btn" data-astro-cid-5ppa6pha>← Back to Invoices</a> <button onclick="window.print()" class="btn btn-primary" data-astro-cid-5ppa6pha>Print / Save A4 PDF</button> </div> <div id="invoiceSheet" class="sheet" data-astro-cid-5ppa6pha> <div style="text-align:center; padding: 40px; color:#64748b;" data-astro-cid-5ppa6pha>Loading GST Tax Invoice...</div> </div> ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/invoicing/print.astro?astro&type=script&index=0&lang.ts")} </body> </html>`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/invoicing/print.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/invoicing/print.astro";
const $$url = "/SBM/invoicing/print";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Print,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
