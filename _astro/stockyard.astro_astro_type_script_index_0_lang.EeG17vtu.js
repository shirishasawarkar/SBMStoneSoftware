const c=new Date().toISOString().slice(0,10);document.getElementById("a-date").value=c;function r(e){const s=Number(e.closing_stock_mt),n=s<0?'<span class="rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700">NEGATIVE</span>':s<50?'<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-700">LOW STOCK</span>':'<span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700">OK</span>';return`
        <button type="button" onclick="loadLedger(${e.id}, '${e.name.replace(/'/g,"\\'")}')" class="text-left rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-blue-400 hover:shadow">
          <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-slate-900">${e.name}</span>
            ${n}
          </div>
          <p class="mt-2 text-2xl font-extrabold ${s<0?"text-rose-600":"text-slate-900"}">${s.toFixed(3)} <span class="text-xs font-semibold text-slate-500">MT</span></p>
          <div class="mt-3 grid grid-cols-2 gap-1 text-[11px] text-slate-500 border-t border-slate-100 pt-2">
            <div>Open: ${Number(e.opening_stock).toFixed(1)}</div>
            <div>In/Prod: ${(Number(e.inward_mt)+Number(e.produced_mt)).toFixed(1)}</div>
            <div>Out/Disp: ${(Number(e.consumed_mt)+Number(e.dispatched_mt)).toFixed(1)}</div>
            <div>Adj: ${Number(e.adjustment_mt).toFixed(1)}</div>
          </div>
        </button>
      `}async function i(){const s=await(await fetch("/api/inventory/stockyard.php")).json();if(!s.success)return;const n=s.materials||[],d=n.filter(t=>t.name.toLowerCase().includes("boulder")||(t.category||"").toLowerCase().includes("raw")),a=n.filter(t=>!d.includes(t));document.getElementById("raw-cards").innerHTML=d.map(r).join("")||'<p class="text-sm text-slate-400">No raw materials.</p>',document.getElementById("finished-cards").innerHTML=a.map(r).join("")||'<p class="text-sm text-slate-400">No finished aggregates.</p>',document.getElementById("a-mat").innerHTML=n.map(t=>`<option value="${t.id}">${t.name} (Sys: ${Number(t.closing_stock_mt).toFixed(3)} MT)</option>`).join("")}window.loadLedger=async(e,s)=>{document.getElementById("ledger-title").textContent=`Stock Movement Ledger — ${s}`;const d=await(await fetch(`/api/inventory/stockyard.php?material_id=${e}`)).json(),a=document.getElementById("ledger-tbody");if(!d.ledger||!d.ledger.length){a.innerHTML='<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">No ledger movements found.</td></tr>';return}a.innerHTML=d.ledger.map(t=>`
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-2.5 text-xs text-slate-600">${t.created_at}</td>
          <td class="px-4 py-2.5"><span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">${t.txn_type}</span></td>
          <td class="px-4 py-2.5 text-xs text-slate-500">${t.ref_table} #${t.ref_id}</td>
          <td class="px-4 py-2.5 text-right font-semibold text-emerald-600">${Number(t.qty_in)>0?"+"+Number(t.qty_in).toFixed(3):"-"}</td>
          <td class="px-4 py-2.5 text-right font-semibold text-rose-600">${Number(t.qty_out)>0?"-"+Number(t.qty_out).toFixed(3):"-"}</td>
          <td class="px-4 py-2.5 text-right font-bold text-slate-900">${Number(t.balance_after).toFixed(3)}</td>
        </tr>
      `).join("")};const o=document.getElementById("audit-modal");document.getElementById("btn-open-audit")?.addEventListener("click",()=>{o.classList.remove("hidden"),o.classList.add("flex")});const l=()=>{o.classList.add("hidden"),o.classList.remove("flex")};document.getElementById("btn-close-audit")?.addEventListener("click",l);document.getElementById("btn-cancel-audit")?.addEventListener("click",l);document.getElementById("audit-form")?.addEventListener("submit",async e=>{e.preventDefault();const s={material_id:Number(document.getElementById("a-mat").value),adjustment_date:document.getElementById("a-date").value,physical_stock_mt:parseFloat(document.getElementById("a-phys").value)||0,reason:document.getElementById("a-reason").value},d=await(await fetch("/api/inventory/stockyard.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(s)})).json();d.success?(l(),document.getElementById("audit-form").reset(),i()):alert(d.error||"Failed to post adjustment")});i();
