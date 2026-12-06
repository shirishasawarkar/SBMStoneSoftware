import { c as createComponent, m as maybeRenderHead, d as addAttribute, a as renderTemplate, g as createAstro } from './astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import 'clsx';

const $$Astro = createAstro();
const $$OptionalPhotoUpload = createComponent(($$result, $$props, $$slots) => {
  const Astro2 = $$result.createAstro($$Astro, $$props, $$slots);
  Astro2.self = $$OptionalPhotoUpload;
  const {
    id = "photo-upload",
    mode = "avatar",
    label = "Profile Photo",
    hint = "JPG, PNG or WebP \xB7 Max 2 MB"
  } = Astro2.props;
  return renderTemplate`${maybeRenderHead()}<div${addAttribute(id, "id")} data-photo-widget${addAttribute(mode, "data-mode")} class="space-y-2"> <div class="flex items-center justify-between"> <label${addAttribute(`${id}-input`, "for")} class="block text-sm font-medium text-slate-700"> ${label} <span class="text-xs font-normal text-slate-400">(Optional)</span> </label> </div> <div data-dropzone tabindex="0" role="button"${addAttribute(`Upload ${label}`, "aria-label")}${addAttribute(`group relative flex cursor-pointer items-center justify-center rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 transition-colors hover:border-[#0066CC] hover:bg-blue-50/30 focus:outline-none focus:ring-2 focus:ring-[#0066CC]/30 ${mode === "card" ? "p-4" : "p-4"}`, "class")}> <input${addAttribute(`${id}-input`, "id")} data-file-input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only"> <!-- Empty / Fallback State --> <div data-empty-state${addAttribute(`flex items-center gap-4 ${mode === "card" ? "w-full flex-col py-3 text-center" : "w-full"}`, "class")}> ${mode === "avatar" ? renderTemplate`<div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-400 shadow-xs"> <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"> <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path> <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path> </svg> </div>` : renderTemplate`<div class="flex aspect-video w-full max-w-[220px] items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-400 shadow-xs"> <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"> <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"></path> </svg> </div>`} <div${addAttribute(mode === "card" ? "text-center" : "text-left", "class")}> <p class="text-sm font-semibold text-slate-700 group-hover:text-[#004799]">Click or drag &amp; drop photo</p> <p class="mt-0.5 text-xs text-slate-400">${hint}</p> </div> </div> <!-- Preview State --> <div data-preview-state${addAttribute(`hidden w-full items-center gap-4 ${mode === "card" ? "flex-col" : ""}`, "class")}> ${mode === "avatar" ? renderTemplate`<img data-preview-img src="" alt="Preview" class="h-16 w-16 shrink-0 rounded-full border border-slate-200 object-cover shadow-xs">` : renderTemplate`<img data-preview-img src="" alt="Vehicle Preview" class="aspect-video w-full max-w-[260px] rounded-xl border border-slate-200 object-cover shadow-xs">`} <div${addAttribute(`flex flex-wrap items-center gap-2 ${mode === "card" ? "justify-center" : ""}`, "class")}> <button data-btn-change type="button" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
Change
</button> <button data-btn-remove type="button" class="cursor-pointer rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
Remove
</button> </div> </div> </div> <p data-photo-error class="hidden text-xs font-medium text-red-600"></p> </div>`;
}, "C:/xampp/htdocs/SBM/frontend/src/components/ui/OptionalPhotoUpload.astro", void 0);

export { $$OptionalPhotoUpload as $ };
