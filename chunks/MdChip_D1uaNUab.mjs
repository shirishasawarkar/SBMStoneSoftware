import { c as createComponent, m as maybeRenderHead, d as addAttribute, f as renderSlot, a as renderTemplate, g as createAstro } from './astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import 'clsx';
/* empty css                            */

const $$Astro = createAstro();
const $$MdChip = createComponent(($$result, $$props, $$slots) => {
  const Astro2 = $$result.createAstro($$Astro, $$props, $$slots);
  Astro2.self = $$MdChip;
  const { tone = "neutral", id, class: className = "" } = Astro2.props;
  return renderTemplate`${maybeRenderHead()}<span${addAttribute(id, "id")}${addAttribute(["md-chip", `md-chip--${tone}`, className], "class:list")} data-astro-cid-t33stvfq> ${renderSlot($$result, $$slots["default"])} </span> `;
}, "C:/xampp/htdocs/SBM/frontend/src/components/ui/MdChip.astro", void 0);

export { $$MdChip as $ };
