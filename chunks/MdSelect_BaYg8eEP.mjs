import { c as createComponent, m as maybeRenderHead, d as addAttribute, a as renderTemplate, g as createAstro } from './astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import 'clsx';
/* empty css                           */

const $$Astro = createAstro();
const $$MdSelect = createComponent(($$result, $$props, $$slots) => {
  const Astro2 = $$result.createAstro($$Astro, $$props, $$slots);
  Astro2.self = $$MdSelect;
  const {
    id,
    name,
    label,
    options,
    value = "",
    helperText,
    errorText,
    required = false,
    disabled = false
  } = Astro2.props;
  const describedBy = errorText ? `${id}-error` : helperText ? `${id}-helper` : void 0;
  return renderTemplate`${maybeRenderHead()}<div${addAttribute(["md-field", Boolean(errorText) && "md-field--error"], "class:list")} data-astro-cid-f5mgk4bj> <label class="md-field__label"${addAttribute(id, "for")} data-astro-cid-f5mgk4bj> ${label} ${required && renderTemplate`<span class="md-field__req" aria-hidden="true" data-astro-cid-f5mgk4bj>*</span>`} </label> <select${addAttribute(id, "id")}${addAttribute(name, "name")}${addAttribute(required, "required")}${addAttribute(disabled, "disabled")}${addAttribute(errorText ? "true" : void 0, "aria-invalid")}${addAttribute(describedBy, "aria-describedby")} class="md-field__select" data-astro-cid-f5mgk4bj> ${options.map((opt) => renderTemplate`<option${addAttribute(opt.value, "value")}${addAttribute(opt.value === value, "selected")}${addAttribute(opt.disabled, "disabled")} data-astro-cid-f5mgk4bj> ${opt.label} </option>`)} </select> ${errorText ? renderTemplate`<p${addAttribute(`${id}-error`, "id")} class="md-field__supporting md-field__supporting--error" role="alert" data-astro-cid-f5mgk4bj> ${errorText} </p>` : helperText ? renderTemplate`<p${addAttribute(`${id}-helper`, "id")} class="md-field__supporting" data-astro-cid-f5mgk4bj> ${helperText} </p>` : null} </div> `;
}, "C:/xampp/htdocs/SBM/frontend/src/components/ui/MdSelect.astro", void 0);

export { $$MdSelect as $ };
