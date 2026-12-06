import { c as createComponent, m as maybeRenderHead, d as addAttribute, a as renderTemplate, f as renderSlot, g as createAstro } from './astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import 'clsx';
/* empty css                           */

const $$Astro = createAstro();
const $$MdCard = createComponent(($$result, $$props, $$slots) => {
  const Astro2 = $$result.createAstro($$Astro, $$props, $$slots);
  Astro2.self = $$MdCard;
  const {
    variant = "outlined",
    title,
    subtitle,
    padding = "md",
    class: className = ""
  } = Astro2.props;
  return renderTemplate`${maybeRenderHead()}<section${addAttribute(["md-card", `md-card--${variant}`, `md-card--pad-${padding}`, className], "class:list")} data-astro-cid-wntmityx> ${(title || subtitle || Astro2.slots.has("header-actions")) && renderTemplate`<header class="md-card__header" data-astro-cid-wntmityx> <div data-astro-cid-wntmityx> ${title && renderTemplate`<h2 class="md-card__title" data-astro-cid-wntmityx>${title}</h2>`} ${subtitle && renderTemplate`<p class="md-card__subtitle" data-astro-cid-wntmityx>${subtitle}</p>`} </div> ${Astro2.slots.has("header-actions") && renderTemplate`<div class="md-card__actions" data-astro-cid-wntmityx> ${renderSlot($$result, $$slots["header-actions"])} </div>`} </header>`} <div class="md-card__body" data-astro-cid-wntmityx> ${renderSlot($$result, $$slots["default"])} </div> </section> `;
}, "C:/xampp/htdocs/SBM/frontend/src/components/ui/MdCard.astro", void 0);

export { $$MdCard as $ };
