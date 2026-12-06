import { c as createComponent, m as maybeRenderHead, d as addAttribute, a as renderTemplate, g as createAstro } from './astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import 'clsx';
/* empty css                           */

const $$Astro = createAstro();
const $$MdTextField = createComponent(($$result, $$props, $$slots) => {
  const Astro2 = $$result.createAstro($$Astro, $$props, $$slots);
  Astro2.self = $$MdTextField;
  const {
    id,
    name,
    label,
    type = "text",
    value,
    placeholder,
    helperText,
    errorText,
    required = false,
    disabled = false,
    readonly = false,
    numeric = false,
    step,
    min,
    max
  } = Astro2.props;
  const describedBy = errorText ? `${id}-error` : helperText ? `${id}-helper` : void 0;
  return renderTemplate`${maybeRenderHead()}<div${addAttribute(["md-field", Boolean(errorText) && "md-field--error"], "class:list")} data-astro-cid-3a5uxvb2> <label class="md-field__label"${addAttribute(id, "for")} data-astro-cid-3a5uxvb2> ${label} ${required && renderTemplate`<span class="md-field__req" aria-hidden="true" data-astro-cid-3a5uxvb2>*</span>`} </label> <input${addAttribute(id, "id")}${addAttribute(name, "name")}${addAttribute(type, "type")}${addAttribute(value, "value")}${addAttribute(placeholder, "placeholder")}${addAttribute(required, "required")}${addAttribute(disabled, "disabled")}${addAttribute(readonly, "readonly")}${addAttribute(step, "step")}${addAttribute(min, "min")}${addAttribute(max, "max")}${addAttribute(errorText ? "true" : void 0, "aria-invalid")}${addAttribute(describedBy, "aria-describedby")}${addAttribute(["md-field__input", numeric && "tabular-nums"], "class:list")} data-astro-cid-3a5uxvb2> ${errorText ? renderTemplate`<p${addAttribute(`${id}-error`, "id")} class="md-field__supporting md-field__supporting--error" role="alert" data-astro-cid-3a5uxvb2> ${errorText} </p>` : helperText ? renderTemplate`<p${addAttribute(`${id}-helper`, "id")} class="md-field__supporting" data-astro-cid-3a5uxvb2> ${helperText} </p>` : null} </div> `;
}, "C:/xampp/htdocs/SBM/frontend/src/components/ui/MdTextField.astro", void 0);

export { $$MdTextField as $ };
