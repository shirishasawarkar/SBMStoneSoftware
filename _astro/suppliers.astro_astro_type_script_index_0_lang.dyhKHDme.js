import{a as d,g as p}from"./api.DsFNOz2X.js";import{r as x}from"./photoUpload.HS1EmjLA.js";import"./url.BRmxfyip.js";const n=document.getElementById("sup-tbody"),b=document.getElementById("sup-count-badge"),l=document.getElementById("sup-alert");let u="";const g=t=>`₹${Number(t||0).toLocaleString("en-IN",{minimumFractionDigits:2,maximumFractionDigits:2})}`;function i(t,s=!1){l.textContent=t,l.className=s?"rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700":"rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700",l.classList.remove("hidden")}async function o(){const t=encodeURIComponent(document.getElementById("sup-search").value.trim()),s=await d(`/masters/suppliers.php?category=${encodeURIComponent(u)}&q=${t}`);if(!s.success){n.innerHTML=`<tr><td colspan="6" class="px-4 py-8 text-center text-red-600">${p(s,"Failed to load suppliers.")}</td></tr>`;return}const r=s.suppliers||[];if(b.textContent=`${r.length} Active Supplier${r.length===1?"":"s"}`,r.length===0){n.innerHTML='<tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">No suppliers found. <a href="/masters/suppliers/new" class="font-semibold text-[#0066CC] hover:underline">Add your first supplier</a>.</td></tr>';return}n.innerHTML=r.map(e=>`
          <tr class="hover:bg-slate-50/70">
            <td class="px-4 py-3.5">
              <div class="flex items-center gap-3">
                ${x(e.photo_path,e.supplier_name)}
                <div>
                  <p class="font-semibold text-slate-900">${e.supplier_name}</p>
                  <p class="text-xs text-slate-500">${e.contact_person||"No contact person"}</p>
                </div>
              </div>
            </td>
            <td class="px-4 py-3.5">
              <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-[#004799]">${e.category}</span>
            </td>
            <td class="px-4 py-3.5 text-xs">
              <p class="font-mono-num font-semibold text-slate-800">${e.mobile}</p>
              <p class="text-slate-500">${e.email||""}</p>
            </td>
            <td class="px-4 py-3.5 text-xs">
              <p class="font-mono-num font-medium text-slate-800">${e.gstin||"Unregistered"}</p>
              <p class="text-slate-500">${e.payment_terms||"15 Days"}</p>
            </td>
            <td class="px-4 py-3.5 text-right font-mono-num font-semibold text-slate-800">${g(e.opening_balance)}</td>
            <td class="px-4 py-3.5 text-right">
              <div class="flex justify-end gap-1.5">
                <a href="/masters/suppliers/new?id=${e.id}" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Edit</a>
                <button type="button" data-del-sup="${e.id}" class="btn-del-sup cursor-pointer rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Archive</button>
              </div>
            </td>
          </tr>
        `).join(""),document.querySelectorAll(".btn-del-sup").forEach(e=>e.addEventListener("click",async()=>{const m=Number(e.dataset.delSup);if(!confirm("Archive this supplier?"))return;const a=await d("/masters/suppliers.php",{method:"DELETE",body:JSON.stringify({id:m})});a.success?(i("Supplier archived."),o()):i(p(a,"Failed to archive supplier."),!0)}))}document.querySelectorAll(".sup-tab").forEach(t=>{t.addEventListener("click",()=>{u=t.dataset.catFilter||"",document.querySelectorAll(".sup-tab").forEach(s=>{s.className=s===t?"sup-tab cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold bg-[#004799] text-white shadow-sm":"sup-tab cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200"}),o()})});let c;document.getElementById("sup-search")?.addEventListener("input",()=>{window.clearTimeout(c),c=window.setTimeout(o,250)});o();
