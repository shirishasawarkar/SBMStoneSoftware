import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
export { renderers } from '../../renderers.mjs';

const $$Roles = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Roles & Permissions \u2014 SBM Stone ERP", "activeNav": "roles" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Roles &amp; Permissions</h1> <p>System RBAC permission matrix enforced server-side across every endpoint.</p> </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Role Matrix" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Roles and Permissions</caption> <thead> <tr> <th scope="col">Code</th> <th scope="col">Role</th> <th scope="col">Description</th> <th scope="col">Permissions Count</th> </tr> </thead> <tbody id="roles-tbody"> <tr><td colspan="4" class="md-table__empty">Loading roles...</td></tr> </tbody> </table> </div> ` })} </div> ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/roles.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/roles.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/settings/roles.astro";
const $$url = "/SBM/settings/roles";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Roles,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
