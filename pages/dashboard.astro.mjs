import { c as createComponent, a as renderTemplate, e as renderHead } from '../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import 'clsx';
export { renderers } from '../renderers.mjs';

var __freeze = Object.freeze;
var __defProp = Object.defineProperty;
var __template = (cooked, raw) => __freeze(__defProp(cooked, "raw", { value: __freeze(cooked.slice()) }));
var _a;
const $$Dashboard = createComponent(($$result, $$props, $$slots) => {
  return renderTemplate(_a || (_a = __template([`<html lang="en"> <head><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=/"><title>Redirecting to Dashboard\u2026</title><script>
      window.location.replace('/');
    <\/script>`, "</head> <body></body></html>"])), renderHead());
}, "C:/xampp/htdocs/SBM/frontend/src/pages/dashboard.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/dashboard.astro";
const $$url = "/SBM/dashboard";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Dashboard,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
