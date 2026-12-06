function a(e){return`₹${(Number.isFinite(e)?e:0).toLocaleString("en-IN",{minimumFractionDigits:2,maximumFractionDigits:2})}`}function s(e){return(e.trade_name||e.legal_name||"SBM Stone Crushers").trim()}function o(e){const t=[];return e.upi_id&&t.push(`UPI ID: ${e.upi_id}`),(e.bank_name||e.account_number||e.ifsc_code)&&t.push(`Bank: ${e.bank_name||"-"} | A/c: ${e.account_number||"-"} | IFSC: ${e.ifsc_code||"-"}`),t.length>0?`
*Payment Details:*
${t.join(`
`)}`:""}function r(e){let t=String(e||"").replace(/[\s+\-()]/g,"").replace(/\D+/g,"");if(t=t.replace(/^0+/,""),t.length===10&&(t=`91${t}`),!/^\d{12}$/.test(t))throw new Error("Invalid WhatsApp number. Enter a valid 10-digit Indian mobile number.");return t}function d(e,t){return`https://wa.me/${r(e)}?text=${encodeURIComponent(t)}`}function m(e){const t=s(e.business),n=e.lastPaymentAmount&&e.lastPaymentAmount>0?`Last Payment Received: ${a(e.lastPaymentAmount)}${e.lastPaymentDate?` (${e.lastPaymentDate})`:""}
`:"",i=e.pendingChequesTotal>0?`Pending Cheques (Under Clearing): ${a(e.pendingChequesTotal)}
`:"";return`Namaste ${e.customerName} ji,

Account summary from *${t}*:
• Previous Balance: ${a(e.previousBalance)}
• New Bills / Debits: ${a(e.newBills)}
`+n+i+`• *Total Due Balance: ${a(e.totalDue)}*

Kindly arrange payment at your earliest convenience.${o(e.business)}

Thank you,
*${t}*`}function $(e){const t=s(e.business);return`Namaste ${e.customerName} ji,

Advance account statement from *${t}*:
• Previous Advance: ${a(e.previousAdvance)}
• Material Supplied / Adjusted: ${a(e.materialSupplied)}
• Latest Advance Received: ${a(e.latestAdvanceReceived)}
• *Remaining Advance Balance: ${a(e.remainingAdvance)} Cr*

Your advance credit is safe with us for upcoming dispatches.

Thank you,
*${t}*`}function h(e){const t=s(e.business),n=e.paymentMode==="CHEQUE"&&e.chequeNo?`CHEQUE (#${e.chequeNo} - ${e.chequeStatus||"PENDING"})`:e.paymentMode,i=e.updatedNetBalance>0?`*Updated Due Balance: ${a(e.updatedNetBalance)}*`:e.updatedNetBalance<0?`*Updated Advance Balance: ${a(Math.abs(e.updatedNetBalance))} Cr*`:"*Account Settled (Balance: ₹0.00)*";return`Namaste ${e.customerName} ji,

Payment receipt from *${t}*:
• Voucher No: *${e.voucherNo}*
• Date: ${e.txnDate}
• Amount Received: *${a(e.amount)}*
• Mode: ${n}
• ${i}

Thank you for your business!
*${t}*`}function N(e){const t=s(e.business),n=e.billingUnit||"MT",i=n!=="MT"&&e.billedQty?`${e.netWeightMt.toFixed(3)} MT (${Number(e.billedQty).toFixed(3)} ${n})`:`${e.netWeightMt.toFixed(3)} MT`,u=e.siteName?`• Delivery Site: ${e.siteName}
`:"",c=e.royaltyPassNo?`• Royalty Pass: ${e.royaltyPassNo}
`:"",l=e.saleType==="CASH"?`• Sale Type: CASH (Total: *${a(e.totalAmount)}*)`:`• Sale Type: CREDIT (Total: *${a(e.totalAmount)}*)${o(e.business)}`;return`Namaste ${e.customerName} ji,

Material dispatched from *${t}*:
• DC No: *${e.dcNo}*
• Date & Time: ${e.dispatchTime}
• Vehicle No: *${e.vehicleNumber}*
• Material: *${e.materialName}*
• Net Weight: *${i}*
`+u+c+`${l}

Vehicle has left the weighbridge. Safe delivery!
*${t}*`}function y(e){const t=s(e.business),n=e.dcCount&&e.dcCount>0?`• Linked Challans: *${e.dcCount} DC(s)*${e.billingPeriodFrom&&e.billingPeriodTo?` (${e.billingPeriodFrom} to ${e.billingPeriodTo})`:""}
`:"",i=e.dueDate?`• Due Date: ${e.dueDate}
`:"";return`Namaste ${e.customerName} ji,

Please find your GST Tax Invoice summary from *${t}*:
• GST Invoice No: *${e.invoiceNo}*
• Invoice Date: ${e.invoiceDate}
`+n+`• Taxable Amount: ${a(e.taxableValue)}
• Total GST: ${a(e.gstAmount)}
• *Grand Total: ${a(e.grandTotal)}*
`+i+`${o(e.business)}

Please find the PDF invoice attached. Thank you for your business!
*${t}*`}export{$ as a,h as b,m as c,d,y as e,r as f,N as g};
