import { c as createComponent, r as renderComponent, a as renderTemplate, m as maybeRenderHead, b as renderScript } from '../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$IndustrialLayout } from '../chunks/IndustrialLayout_C2vXyyvg.mjs';
export { renderers } from '../renderers.mjs';

const $$Login = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Login | SBM Stone Crusher ERP", "fullBleed": true }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="flex min-h-[86vh] items-center justify-center py-6"> <div class="grid w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-xl lg:grid-cols-12"> <!-- Left Cobalt Blue Panel --> <aside class="flex flex-col justify-between bg-[#004799] p-8 text-white lg:col-span-4 lg:p-10"> <div> <div class="flex items-center gap-2.5"> <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-sm font-extrabold text-white ring-1 ring-white/30">
S
</div> <span class="text-lg font-bold tracking-tight">SBM Stone</span> </div> <div class="mt-10 space-y-4"> <h2 class="text-xl font-bold leading-snug text-white">Stone Crusher Management ERP</h2> <p class="text-sm text-blue-100/85">
Manage weighbridge slips, aggregate inventory, GST billing, and plant staff from one unified workspace.
</p> </div> </div> <p class="mt-10 text-xs text-blue-200/70">All rights reserved @SBM Stone ERP</p> </aside> <!-- Right White Form Panel --> <div class="flex flex-col justify-center p-8 sm:p-12 lg:col-span-8"> <div class="mx-auto w-full max-w-md"> <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Welcome Back</p> <h1 class="mt-1 text-2xl font-bold text-slate-900">Sign In to SBM Stone</h1> <p class="mt-1.5 text-sm text-slate-500">Enter your registered mobile number or email to continue.</p> <div id="login-error" role="alert" class="mt-5 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></div> <form id="login-form" class="mt-6 space-y-4" novalidate> <div> <label for="identifier" class="mb-1.5 block text-sm font-medium text-slate-700">
Mobile Number or Email
</label> <input id="identifier" name="identifier" type="text" required placeholder="10-digit mobile or email" class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0066CC] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0066CC]/20"> </div> <div> <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
Password
</label> <input id="password" name="password" type="password" required placeholder="Enter your password" class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#0066CC] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0066CC]/20"> </div> <div class="pt-2"> <button id="btn-login" type="submit" class="w-full cursor-pointer rounded-lg bg-[#0066CC] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#0052A3] focus:outline-none focus:ring-2 focus:ring-[#0066CC] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
Sign In
</button> </div> </form> <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600"> <div class="flex items-center justify-between gap-2"> <div> <p class="font-semibold text-slate-800">Demo Credentials (Shree Balaji Stone Crushers)</p> <p class="mt-0.5">Email: <code class="font-mono text-slate-900">owner@balajicrushers.local</code></p> <p>Password: <code class="font-mono text-slate-900">Balaji@2026</code></p> </div> <button id="btn-fill-demo" type="button" class="shrink-0 cursor-pointer rounded-md border border-slate-300 bg-white px-2.5 py-1.5 font-medium text-slate-700 hover:bg-slate-100">
Fill
</button> </div> </div> <p class="mt-6 text-center text-sm text-slate-500">
New crusher plant?
<a href="/register" class="font-semibold text-[#0066CC] hover:text-[#004799]">Register your business</a> </p> </div> </div> </div> </div> ${renderScript($$result2, "C:/xampp/htdocs/SBM/frontend/src/pages/login.astro?astro&type=script&index=0&lang.ts")} ` })}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/login.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/login.astro";
const $$url = "/SBM/login";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Login,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
