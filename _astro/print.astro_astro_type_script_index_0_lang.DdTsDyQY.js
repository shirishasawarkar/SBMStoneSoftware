const h=new URLSearchParams(window.location.search).get("id")||"";function i(a){return"₹"+Number(a||0).toLocaleString("en-IN",{minimumFractionDigits:2,maximumFractionDigits:2})}function y(a){const d=["","One ","Two ","Three ","Four ","Five ","Six ","Seven ","Eight ","Nine ","Ten ","Eleven ","Twelve ","Thirteen ","Fourteen ","Fifteen ","Sixteen ","Seventeen ","Eighteen ","Nineteen "],v=["","","Twenty","Thirty","Forty","Fifty","Sixty","Seventy","Eighty","Ninety"],n=Math.floor(Math.abs(a));if(n===0)return"Zero Rupees Only";const t=("000000000"+n).slice(-9),s=parseInt(t.slice(0,2),10),g=parseInt(t.slice(2,4),10),c=parseInt(t.slice(4,6),10),r=parseInt(t.slice(6,7),10),p=parseInt(t.slice(7,9),10),l=e=>e<20?d[e]:v[Math.floor(e/10)]+" "+d[e%10];let o="";return s&&(o+=l(s)+"Crore "),g&&(o+=l(g)+"Lakh "),c&&(o+=l(c)+"Thousand "),r&&(o+=d[r]+"Hundred "),p&&(o+=(o!==""?"and ":"")+l(p)),o.trim()+" Rupees Only"}async function f(){const a=document.getElementById("invoiceSheet");if(!h){a.innerHTML='<div style="color:#dc2626;padding:24px;">Missing invoice ID.</div>';return}const d="/SBM".replace(/\/$/,""),n=await(await fetch(`${d}/api/invoicing/invoices.php?id=${encodeURIComponent(h)}`)).json();if(!n.success){a.innerHTML=`<div style="color:#dc2626;padding:24px;">${n.error||"Invoice not found"}</div>`;return}const t=n.invoice,s=n.business||{},g=n.items||[],c=n.linked_dcs||[],r=t.supply_type==="INTER_STATE",p=s.logo_path?s.logo_path.startsWith("http")?s.logo_path:`${d}${s.logo_path.startsWith("/")?"":"/"}${s.logo_path}`:"",l=p?`<img src="${p}" alt="Logo" style="height:48px;object-fit:contain;margin-bottom:6px;" />`:"",o=g.map((e,x)=>`
          <tr>
            <td class="text-center">${x+1}</td>
            <td>${e.material_name||e.description||""}</td>
            <td class="text-center">${e.hsn_code||"2517"}</td>
            <td class="text-right">${Number(e.quantity_mt||e.quantity||0).toFixed(2)} ${e.unit||"MT"}</td>
            <td class="text-right">${i(e.rate_per_unit||e.rate||0)}</td>
            <td class="text-right">${i(e.taxable_amount||0)}</td>
            ${r?`<td class="text-right">${i(e.igst_amount||0)}</td>`:`<td class="text-right">${i(e.cgst_amount||0)}</td><td class="text-right">${i(e.sgst_amount||0)}</td>`}
            <td class="text-right"><strong>${i(e.total_amount||0)}</strong></td>
          </tr>
        `).join("");a.innerHTML=`
          <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #0f172a;padding-bottom:12px;margin-bottom:14px;">
            <div>
              ${l}
              <div style="font-size:18px;font-weight:800;color:#0f172a;">${s.trade_name||s.legal_name||"SBM Stone Crushers"}</div>
              <div style="font-size:11px;color:#475569;">${s.address||""}</div>
              <div style="font-size:11px;color:#475569;">GSTIN: <strong>${s.gstin||"-"}</strong> | Phone: ${s.phone||"-"}</div>
            </div>
            <div style="text-align:right;">
              <div style="font-size:16px;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;">Tax Invoice</div>
              <div style="font-size:12px;margin-top:4px;">Invoice No: <strong>${t.invoice_number}</strong></div>
              <div style="font-size:12px;">Date: <strong>${t.invoice_date}</strong></div>
              <div style="font-size:11px;color:#475569;">Status: ${t.status}</div>
            </div>
          </div>

          <div class="grid-2">
            <div class="box">
              <div style="font-size:10px;font-weight:700;text-transform:uppercase;color:#64748b;margin-bottom:4px;">Billed To</div>
              <div style="font-weight:700;">${t.customer_name||""}</div>
              <div>${t.billing_address||""}</div>
              <div>GSTIN: <strong>${t.customer_gstin||"Unregistered"}</strong></div>
              <div>Mobile: ${t.customer_mobile||"-"}</div>
            </div>
            <div class="box">
              <div style="font-size:10px;font-weight:700;text-transform:uppercase;color:#64748b;margin-bottom:4px;">Dispatch &amp; Supply Details</div>
              <div>Supply Type: <strong>${r?"Inter-State (IGST)":"Intra-State (CGST + SGST)"}</strong></div>
              <div>Place of Supply: <strong>${t.place_of_supply||"-"}</strong></div>
              <div>Linked DCs: <strong>${c.length?c.map(e=>e.dc_number).join(", "):"-"}</strong></div>
            </div>
          </div>

          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Description of Goods</th>
                <th>HSN</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Rate</th>
                <th class="text-right">Taxable</th>
                ${r?'<th class="text-right">IGST</th>':'<th class="text-right">CGST</th><th class="text-right">SGST</th>'}
                <th class="text-right">Total</th>
              </tr>
            </thead>
            <tbody>
              ${o}
            </tbody>
          </table>

          <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-top:14px;gap:16px;">
            <div class="box" style="flex:1;">
              <div style="font-size:10px;font-weight:700;text-transform:uppercase;color:#64748b;">Amount in Words</div>
              <div style="font-weight:600;margin-top:4px;">${y(Number(t.grand_total||0))}</div>
            </div>
            <div class="box" style="width:240px;">
              <div style="display:flex;justify-content:space-between;"><span>Taxable Value:</span><span>${i(t.taxable_total||0)}</span></div>
              ${r?`<div style="display:flex;justify-content:space-between;"><span>IGST:</span><span>${i(t.igst_total||0)}</span></div>`:`<div style="display:flex;justify-content:space-between;"><span>CGST:</span><span>${i(t.cgst_total||0)}</span></div>
                   <div style="display:flex;justify-content:space-between;"><span>SGST:</span><span>${i(t.sgst_total||0)}</span></div>`}
              <div style="display:flex;justify-content:space-between;border-top:1px solid #cbd5e1;margin-top:6px;padding-top:6px;font-weight:800;font-size:14px;">
                <span>Grand Total:</span><span>${i(t.grand_total||0)}</span>
              </div>
            </div>
          </div>

          <div style="margin-top:28px;display:flex;justify-content:space-between;font-size:11px;color:#475569;">
            <div>Customer Signature</div>
            <div style="text-align:right;">For <strong>${s.trade_name||"SBM Stone Crushers"}</strong><br/><br/>Authorised Signatory</div>
          </div>
        `}f();
