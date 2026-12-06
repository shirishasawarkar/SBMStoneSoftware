import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Users = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Users & Access \u2014 SBM Stone ERP", "activeNav": "users" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Users &amp; Plant Access</h1> <p>Assign roles and restrict plant access within the active company.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "user-modal" } }, { "default": async ($$result3) => renderTemplate`Add User` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Company Users" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Company Users</caption> <thead> <tr> <th scope="col">Name</th> <th scope="col">Email</th> <th scope="col">Role</th> <th scope="col">Plant Scope</th> <th scope="col">Status</th> </tr> </thead> <tbody id="users-tbody"> <tr><td colspan="5" class="md-table__empty">Loading users...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "user-modal", "title": "Create Company User" }, { "default": async ($$result3) => renderTemplate` <form id="user-form" class="md-stack"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "usr-name", "name": "full_name", "label": "Full Name", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "usr-email", "name": "email", "label": "Email", "type": "email", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "usr-phone", "name": "phone", "label": "Phone" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "usr-pass", "name": "password", "label": "Password (min 10 chars)", "type": "password", "required": true })} <div class="ctx-field"> <label for="usr-role">Role</label> <select id="usr-role" name="role_id" class="ctx-select"></select> </div> <label style="display:flex;align-items:center;gap:8px;font-size:0.875rem;"> <input id="usr-all-plants" type="checkbox" name="all_plants" checked>
Access all company plants
</label> <div id="usr-plants-box" class="md-stack" hidden> <label style="font-size:0.8125rem;font-weight:600;">Permitted Plants</label> <div id="usr-plants-list" class="md-row"></div> </div> </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "user-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "usr-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Create User` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/users.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/users.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/settings/users.astro";
const $$url = "/SBM/settings/users";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Users,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
