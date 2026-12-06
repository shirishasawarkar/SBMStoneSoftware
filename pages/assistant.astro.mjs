import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton } from '../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../renderers.mjs';

const $$Index = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Optional AI Assistant \u2014 SBM Stone ERP", "activeNav": "assistant" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Read-Only ERP Report Assistant (Optional)</h1> <p>
Disabled by default (<code>AI_ASSISTANT_ENABLED=false</code>). Routes authorized questions strictly through parameterized, RBAC-scoped read-only tools.
</p> </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Assistant Status" }, { "default": async ($$result3) => renderTemplate` <p id="ai-status-banner">Checking assistant configuration...</p> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Ask Read-Only Business Question" }, { "default": async ($$result3) => renderTemplate` <form id="ai-form" class="md-stack"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "ai_q", "name": "question", "label": "Question (e.g. production yield, GST sales summary, compliance expiry, stock inventory)", "required": true, "placeholder": "What is our current inventory and production overview?" })} <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit", "id": "ai-submit-btn" }, { "default": async ($$result4) => renderTemplate`Ask Assistant` })} </div> </form> <div id="ai-answer-box" style="margin-top:var(--space-4);display:none;"> <strong>Response:</strong> <p id="ai-answer-text" style="white-space:pre-wrap;"></p> <pre id="ai-facts-json" class="mono" style="font-size:0.75rem;overflow-x:auto;"></pre> </div> ` })} </div> ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/assistant/index.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/assistant/index.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/assistant/index.astro";
const $$url = "/SBM/assistant";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Index,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
