import{a as b}from"./api.pXifKfiS.js";import{w as v}from"./url.BRmxfyip.js";let l=[];function o(t){return String(t??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;")}function c(){const t=document.getElementById("alerts-tbody"),s=document.getElementById("notif-sev-filter")?.value||"";if(!t)return;const e=s?l.filter(n=>n.severity===s):l;if(e.length===0){t.innerHTML='<tr><td colspan="5" class="px-4 py-8 text-center text-xs text-emerald-700 font-medium">All clear — no matching alerts.</td></tr>';return}const a={critical:"bg-red-50 text-red-700 border-red-200",warning:"bg-amber-50 text-amber-800 border-amber-200",info:"bg-blue-50 text-[#004799] border-blue-200"};t.innerHTML=e.map(n=>`
        <tr class="hover:bg-slate-50/70">
          <td class="px-4 py-3 whitespace-nowrap">
            <span class="inline-block rounded-md border px-2 py-0.5 text-[10px] font-bold uppercase ${a[n.severity]||a.info}">${o(n.severity)}</span>
          </td>
          <td class="px-4 py-3 whitespace-nowrap text-xs font-semibold text-slate-700">${o(n.category)}</td>
          <td class="px-4 py-3 text-xs font-semibold text-slate-900">${o(n.title)}</td>
          <td class="px-4 py-3 text-xs text-slate-500">${o(n.details)}</td>
          <td class="px-4 py-3 text-right whitespace-nowrap">
            <a href="${v(n.href||"/")}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-[#004799] hover:bg-blue-50">${o(n.action||"Open")}</a>
          </td>
        </tr>
      `).join("")}async function u(){const t=await b("/api/notifications/index.php");if(!t?.success)return;l=Array.isArray(t.alerts)?t.alerts:[];const s=t.counts||{};document.getElementById("cnt-total").textContent=String(s.total||0),document.getElementById("cnt-critical").textContent=String(s.critical||0),document.getElementById("cnt-warning").textContent=String(s.warning||0),document.getElementById("cnt-info").textContent=String(s.info||0),c();const e=Array.isArray(t.whatsapp_logs)?t.whatsapp_logs:[],a=document.getElementById("wa-logs-card"),n=document.getElementById("wa-tbody");a&&n&&(a.classList.toggle("hidden",e.length===0),e.length>0&&(n.innerHTML=e.map(r=>`
            <tr class="hover:bg-slate-50/70">
              <td class="px-4 py-3 text-xs text-slate-500 font-mono-num">${o(String(r.created_at||"").slice(0,16))}</td>
              <td class="px-4 py-3 text-xs font-semibold text-slate-900">${o(r.customer_name)}</td>
              <td class="px-4 py-3 text-xs text-slate-600 font-mono-num">${o(r.whatsapp_number)}</td>
              <td class="px-4 py-3 text-xs font-semibold text-[#004799]">${o(r.message_type)}</td>
              <td class="px-4 py-3 text-right text-xs font-semibold text-slate-900 font-mono-num">₹${Number(r.balance_snapshot||0).toFixed(2)}</td>
              <td class="px-4 py-3 text-xs text-slate-600">${o(r.promised_date||"—")}</td>
            </tr>
          `).join("")))}document.getElementById("notif-sev-filter")?.addEventListener("change",c);document.getElementById("notif-read-filter")?.addEventListener("change",c);document.getElementById("notif-search-input")?.addEventListener("input",c);document.getElementById("notif-clear-filters")?.addEventListener("click",()=>{const t=document.getElementById("notif-sev-filter"),s=document.getElementById("notif-read-filter"),e=document.getElementById("notif-search-input");t&&(t.value=""),s&&(s.value=""),e&&(e.value=""),c()});document.getElementById("notif-refresh-btn")?.addEventListener("click",u);u();async function _(){const t=document.getElementById("super-admin-notif-controls"),s=document.getElementById("admin-settings-tbody"),e=document.getElementById("admin-settings-status");if(!(!t||!s))try{const a=window.__SBM_API_BASE__||"/SBM/api",n=await fetch(`${a}/v1/notifications/settings`,{credentials:"include"});if(!n.ok)return;const i=(await n.json())?.data||[];if(!Array.isArray(i)||i.length===0)return;t.classList.remove("hidden"),s.innerHTML=i.map(d=>`
          <tr>
            <td class="px-3 py-2.5 font-medium text-slate-600">${d.category}</td>
            <td class="px-3 py-2.5 font-semibold text-slate-900">${d.event_label}</td>
            <td class="px-3 py-2.5 text-center">
              <input type="checkbox" data-event="${d.event_key}" data-field="send_to_owner" ${Number(d.send_to_owner)===1?"checked":""} class="admin-notif-toggle h-4 w-4 accent-[#004799] cursor-pointer" />
            </td>
            <td class="px-3 py-2.5 text-center">
              <input type="checkbox" data-event="${d.event_key}" data-field="send_push" ${Number(d.send_push)===1?"checked":""} class="admin-notif-toggle h-4 w-4 accent-[#004799] cursor-pointer" />
            </td>
          </tr>
        `).join(""),s.querySelectorAll(".admin-notif-toggle").forEach(d=>{d.addEventListener("change",async f=>{const p=f.target,g=p.dataset.event||"",m=p.closest("tr"),x=m?.querySelector('input[data-field="send_to_owner"]'),y=m?.querySelector('input[data-field="send_push"]');e&&(e.textContent="Saving...");try{const h=document.cookie.match(/(?:^|;\s*)csrf_token=([^;]+)/)?.[1]||"";await fetch(`${a}/v1/notifications/settings`,{method:"POST",credentials:"include",headers:{"Content-Type":"application/json","X-CSRF-Token":decodeURIComponent(h)},body:JSON.stringify({event_key:g,send_to_owner:x?.checked??!0,send_push:y?.checked??!0})}),e&&(e.textContent="Saved")}catch{e&&(e.textContent="Save failed")}})})}catch{}}_();
