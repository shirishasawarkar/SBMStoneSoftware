export interface BusinessWhatsAppProfile {
  legal_name?: string | null;
  trade_name?: string | null;
  upi_id?: string | null;
  bank_name?: string | null;
  account_number?: string | null;
  ifsc_code?: string | null;
}

export interface DueReminderParams {
  customerName: string;
  previousBalance: number;
  newBills: number;
  lastPaymentAmount?: number | null;
  lastPaymentDate?: string | null;
  pendingChequesTotal: number;
  totalDue: number;
  business: BusinessWhatsAppProfile;
}

export interface AdvanceStatementParams {
  customerName: string;
  previousAdvance: number;
  materialSupplied: number;
  latestAdvanceReceived: number;
  remainingAdvance: number;
  business: BusinessWhatsAppProfile;
}

export interface ReceiptMessageParams {
  customerName: string;
  voucherNo: string;
  txnDate: string;
  amount: number;
  paymentMode: string;
  chequeNo?: string | null;
  chequeStatus?: string | null;
  updatedNetBalance: number;
  business: BusinessWhatsAppProfile;
}

export interface DispatchChallanMessageParams {
  customerName: string;
  dcNo: string;
  dispatchTime: string;
  vehicleNumber: string;
  materialName: string;
  netWeightMt: number;
  billedQty?: number | null;
  billingUnit?: string | null;
  siteName?: string | null;
  saleType: string;
  totalAmount: number;
  royaltyPassNo?: string | null;
  business: BusinessWhatsAppProfile;
}

function fmtInr(amount: number): string {
  const num = Number.isFinite(amount) ? amount : 0;
  return `₹${num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function resolveBizName(biz: BusinessWhatsAppProfile): string {
  return (biz.trade_name || biz.legal_name || 'SBM Stone Crushers').trim();
}

function buildPaymentDetailsBlock(biz: BusinessWhatsAppProfile): string {
  const lines: string[] = [];
  if (biz.upi_id) {
    lines.push(`UPI ID: ${biz.upi_id}`);
  }
  if (biz.bank_name || biz.account_number || biz.ifsc_code) {
    lines.push(
      `Bank: ${biz.bank_name || '-'} | A/c: ${biz.account_number || '-'} | IFSC: ${biz.ifsc_code || '-'}`
    );
  }
  return lines.length > 0 ? `\n*Payment Details:*\n${lines.join('\n')}` : '';
}

/**
 * Normalizes an Indian mobile number for wa.me links.
 * Strips spaces, +, -, (), and leading 0; prepends '91' if 10 digits remain.
 * Throws an Error if the resulting number is not a valid 12-digit Indian number.
 */
export function formatIndianWhatsAppNumber(raw: string): string {
  let digits = String(raw || '').replace(/[\s+\-()]/g, '').replace(/\D+/g, '');
  digits = digits.replace(/^0+/, '');

  if (digits.length === 10) {
    digits = `91${digits}`;
  }

  if (!/^\d{12}$/.test(digits)) {
    throw new Error('Invalid WhatsApp number. Enter a valid 10-digit Indian mobile number.');
  }
  return digits;
}

/**
 * Builds a 100% free wa.me click-to-chat URL with URI-encoded message text.
 */
export function buildWhatsAppUrl(phone: string, message: string): string {
  const cleanPhone = formatIndianWhatsAppNumber(phone);
  return `https://wa.me/${cleanPhone}?text=${encodeURIComponent(message)}`;
}

/**
 * 1. Due Reminder Message (for customers with positive Due balance).
 */
export function buildDueReminderMessage(p: DueReminderParams): string {
  const bizName = resolveBizName(p.business);
  const lastPayLine =
    p.lastPaymentAmount && p.lastPaymentAmount > 0
      ? `Last Payment Received: ${fmtInr(p.lastPaymentAmount)}${p.lastPaymentDate ? ` (${p.lastPaymentDate})` : ''}\n`
      : '';
  const pendingChqLine =
    p.pendingChequesTotal > 0
      ? `Pending Cheques (Under Clearing): ${fmtInr(p.pendingChequesTotal)}\n`
      : '';

  return (
    `Namaste ${p.customerName} ji,\n\n` +
    `Account summary from *${bizName}*:\n` +
    `• Previous Balance: ${fmtInr(p.previousBalance)}\n` +
    `• New Bills / Debits: ${fmtInr(p.newBills)}\n` +
    lastPayLine +
    pendingChqLine +
    `• *Total Due Balance: ${fmtInr(p.totalDue)}*\n\n` +
    `Kindly arrange payment at your earliest convenience.` +
    `${buildPaymentDetailsBlock(p.business)}\n\n` +
    `Thank you,\n*${bizName}*`
  );
}

/**
 * 2. Advance Statement Message (for customers with negative / Advance balance — never asks for payment).
 */
export function buildAdvanceStatementMessage(p: AdvanceStatementParams): string {
  const bizName = resolveBizName(p.business);
  return (
    `Namaste ${p.customerName} ji,\n\n` +
    `Advance account statement from *${bizName}*:\n` +
    `• Previous Advance: ${fmtInr(p.previousAdvance)}\n` +
    `• Material Supplied / Adjusted: ${fmtInr(p.materialSupplied)}\n` +
    `• Latest Advance Received: ${fmtInr(p.latestAdvanceReceived)}\n` +
    `• *Remaining Advance Balance: ${fmtInr(p.remainingAdvance)} Cr*\n\n` +
    `Your advance credit is safe with us for upcoming dispatches.\n\n` +
    `Thank you,\n*${bizName}*`
  );
}

/**
 * 3. Instant Payment / Advance Receipt Message right after posting a voucher.
 */
export function buildReceiptMessage(p: ReceiptMessageParams): string {
  const bizName = resolveBizName(p.business);
  const modeDetail =
    p.paymentMode === 'CHEQUE' && p.chequeNo
      ? `CHEQUE (#${p.chequeNo} - ${p.chequeStatus || 'PENDING'})`
      : p.paymentMode;

  const balanceLabel =
    p.updatedNetBalance > 0
      ? `*Updated Due Balance: ${fmtInr(p.updatedNetBalance)}*`
      : p.updatedNetBalance < 0
        ? `*Updated Advance Balance: ${fmtInr(Math.abs(p.updatedNetBalance))} Cr*`
        : `*Account Settled (Balance: ₹0.00)*`;

  return (
    `Namaste ${p.customerName} ji,\n\n` +
    `Payment receipt from *${bizName}*:\n` +
    `• Voucher No: *${p.voucherNo}*\n` +
    `• Date: ${p.txnDate}\n` +
    `• Amount Received: *${fmtInr(p.amount)}*\n` +
    `• Mode: ${modeDetail}\n` +
    `• ${balanceLabel}\n\n` +
    `Thank you for your business!\n*${bizName}*`
  );
}

/**
 * 4. Free WhatsApp Dispatch Challan Alert (sent right after 2nd gross weighment).
 */
export function buildDispatchChallanMessage(p: DispatchChallanMessageParams): string {
  const bizName = resolveBizName(p.business);
  const unit = p.billingUnit || 'MT';
  const qtyLine =
    unit !== 'MT' && p.billedQty
      ? `${p.netWeightMt.toFixed(3)} MT (${Number(p.billedQty).toFixed(3)} ${unit})`
      : `${p.netWeightMt.toFixed(3)} MT`;

  const siteLine = p.siteName ? `• Delivery Site: ${p.siteName}\n` : '';
  const royaltyLine = p.royaltyPassNo ? `• Royalty Pass: ${p.royaltyPassNo}\n` : '';
  const paymentNote =
    p.saleType === 'CASH'
      ? `• Sale Type: CASH (Total: *${fmtInr(p.totalAmount)}*)`
      : `• Sale Type: CREDIT (Total: *${fmtInr(p.totalAmount)}*)${buildPaymentDetailsBlock(p.business)}`;

  return (
    `Namaste ${p.customerName} ji,\n\n` +
    `Material dispatched from *${bizName}*:\n` +
    `• DC No: *${p.dcNo}*\n` +
    `• Date & Time: ${p.dispatchTime}\n` +
    `• Vehicle No: *${p.vehicleNumber}*\n` +
    `• Material: *${p.materialName}*\n` +
    `• Net Weight: *${qtyLine}*\n` +
    siteLine +
    royaltyLine +
    `${paymentNote}\n\n` +
    `Vehicle has left the weighbridge. Safe delivery!\n*${bizName}*`
  );
}


export interface GstInvoiceMessageParams {
  customerName: string;
  invoiceNo: string;
  invoiceDate: string;
  dueDate?: string | null;
  dcCount?: number;
  billingPeriodFrom?: string | null;
  billingPeriodTo?: string | null;
  taxableValue: number;
  gstAmount: number;
  grandTotal: number;
  business: BusinessWhatsAppProfile;
}

/**
 * 5. GST Tax Invoice Notification (Free wa.me click-to-chat).
 */
export function buildGstInvoiceMessage(p: GstInvoiceMessageParams): string {
  const bizName = resolveBizName(p.business);
  const dcLine =
    p.dcCount && p.dcCount > 0
      ? `• Linked Challans: *${p.dcCount} DC(s)*${p.billingPeriodFrom && p.billingPeriodTo ? ` (${p.billingPeriodFrom} to ${p.billingPeriodTo})` : ''}\n`
      : '';
  const dueLine = p.dueDate ? `• Due Date: ${p.dueDate}\n` : '';

  return (
    `Namaste ${p.customerName} ji,\n\n` +
    `Please find your GST Tax Invoice summary from *${bizName}*:\n` +
    `• GST Invoice No: *${p.invoiceNo}*\n` +
    `• Invoice Date: ${p.invoiceDate}\n` +
    dcLine +
    `• Taxable Amount: ${fmtInr(p.taxableValue)}\n` +
    `• Total GST: ${fmtInr(p.gstAmount)}\n` +
    `• *Grand Total: ${fmtInr(p.grandTotal)}*\n` +
    dueLine +
    `${buildPaymentDetailsBlock(p.business)}\n\n` +
    `Please find the PDF invoice attached. Thank you for your business!\n*${bizName}*`
  );
}

export interface DailyClosingParams {
  date: string;
  plantName?: string;
  inwardMt: number;
  dispatchedMt: number;
  totalSales: number;
  cashCollected: number;
  cashExpenses: number;
  netCashInHand: number;
  dieselIssuedL: number;
  dieselAnomalies: number;
  pendingApprovals: number;
  totalReceivables: number;
}

/**
 * End-of-Day Owner Closing Snapshot for 1-click free WhatsApp reporting.
 */
export function buildDailyOwnerClosingMessage(c: DailyClosingParams): string {
  const title = c.plantName ? `*${c.plantName} — Daily Closing (${c.date})*` : `*SBM Stone — Daily Closing (${c.date})*`;
  return [
    title,
    `--------------------------------`,
    `Inward Boulder: *${c.inwardMt.toFixed(2)} MT*`,
    `Dispatched: *${c.dispatchedMt.toFixed(2)} MT*`,
    `Total Sales: *${fmtInr(c.totalSales)}*`,
    `Cash Collected: *${fmtInr(c.cashCollected)}*`,
    `Cash Expenses: *${fmtInr(c.cashExpenses)}*`,
    `Net Cash in Hand: *${fmtInr(c.netCashInHand)}*`,
    `Diesel Issued: *${c.dieselIssuedL.toFixed(1)} L*` + (c.dieselAnomalies > 0 ? ` (⚠ ${c.dieselAnomalies} Anomaly)` : ''),
    `Pending Approvals: *${c.pendingApprovals}*`,
    `Total Receivables: *${fmtInr(c.totalReceivables)}*`,
  ].join('\n');
}
