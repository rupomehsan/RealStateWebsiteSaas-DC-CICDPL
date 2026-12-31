import axios from "axios";
import { auth_store } from "../../../../GlobalStore/auth_store";
import { site_settings_store } from "../../../../GlobalStore/site_settings_store";
import { locale } from "../../../../plugins/i18n";
import { today } from "../../InventoryManagement/Stock/inventory.js";
import "../../InventoryManagement/Stock/inventory.css";
import "./books.css";

// The Accounts pages are written in both languages themselves (their sentences are built around numbers and names),
// so they carry translate="no" and the panel's translator skips them.
export const say = (en, bn) => (locale.value === "bn" ? bn : en);
export const can = (slug) => auth_store().has_permission(slug);

export const shop = () => site_settings_store().get_setting_value("site_name") || "";
export const now = today;
/** First and last day of this month (0) or one before it */
export const month = (back) => {
  const [y, m] = today().split("-").map(Number);
  const at = (d) => d.toISOString().slice(0, 10);
  return [at(new Date(Date.UTC(y, m - 1 - back, 1))), at(new Date(Date.UTC(y, m - back, 0)))];
};
export const TYPES = { asset: ["Asset", "সম্পদ"], liability: ["Liability", "দায়"], equity: ["Equity", "মালিকানা"], income: ["Income", "আয়"], expense: ["Expense", "ব্যয়"] };

const whole = (v) => Math.abs(Number(v || 0)).toLocaleString("en-IN", { maximumFractionDigits: 2 });
export const tk = (v) => `${v < -0.004 ? "−" : ""}৳${whole(v)}`;
export const day = (iso) => (iso ? new Date(`${iso.slice(0, 10)}T00:00:00`).toLocaleDateString(locale.value === "bn" ? "bn-BD" : "en-GB", { day: "numeric", month: "short", year: "numeric" }) : "");
export const age = (iso, today) => Math.max(0, Math.round((new Date(today) - new Date(iso)) / 86400000));

const clean = (params) => Object.fromEntries(Object.entries(params).filter(([, v]) => v !== "" && v !== null && v !== undefined));
const tell = (error) => {
  const answer = error.response?.data;
  window.s_alert(Object.values(answer?.errors || {})[0]?.[0] || answer?.message || say("Something went wrong. Please try again.", "সমস্যা হয়েছে। আবার চেষ্টা করুন।"), "error");
  throw error;
};
/** Reads and writes under /books (or a full path); the message of a refusal is shown, and the promise fails */
export const get = (path = "", params = {}) => axios.get(path.startsWith("/") ? path.slice(1) : `books/${path}`.replace(/\/$/, ""), { params: clean(params), noCache: true }).then((r) => r.data.data, tell);
export const send = (path, data = {}) => axios.post(path.startsWith("/") ? path.slice(1) : `books/${path}`, data).then((r) => r.data.data, tell);

/* ready-made accounts and the kinds of entries */
const NAMES = {
  "Cash in hand": "হাতে নগদ", bKash: "বিকাশ", Nagad: "নগদ (মোবাইল)", Rocket: "রকেট", Bank: "ব্যাংক", "Accounts receivable": "কাস্টমারের কাছে পাওনা", "Courier receivable": "কুরিয়ারের কাছে পাওনা",
  Inventory: "স্টকের মাল", "Decoration and furniture": "ডেকোরেশন ও ফার্নিচার", "Accounts payable": "সাপ্লায়ারের কাছে দেনা", "Loans payable": "ধার-লোন", "VAT payable": "দেওয়ার ভ্যাট",
  "Owner's capital": "মালিকের মূলধন", "Owner's drawings": "মালিকের উত্তোলন", Sales: "বিক্রি", "Delivery income": "ডেলিভারি চার্জ থেকে আয়", "Sales discount": "বিক্রিতে ছাড়",
  "Sales returns": "বিক্রি ফেরত", "Other income": "অন্যান্য আয়", "Cost of goods sold": "বিক্রি হওয়া মালের কেনা দাম", "Carriage inward": "মাল আনার খরচ", "Purchase discount": "কেনায় ছাড়",
  "Shop rent": "দোকান ভাড়া", "Staff salary": "স্টাফের বেতন", Electricity: "বিদ্যুৎ বিল", Internet: "ইন্টারনেট", Advertising: "বিজ্ঞাপন", Packaging: "প্যাকেজিং", Transport: "যাতায়াত", "Owner's salary": "মালিকের বেতন", "Other expenses": "অন্যান্য খরচ",
  "Courier charge": "কুরিয়ার চার্জ", "Charge for returned parcels": "ফেরত পার্সেলের চার্জ", "Damaged goods": "নষ্ট মাল", "Stock loss and adjustment": "হারানো মাল ও স্টক সংশোধন", "Cash short or over": "ক্যাশ কম-বেশি",
  "Bad debts": "আদায় না হওয়া বাকি", Depreciation: "ডেকোরেশনের ক্ষয় (অবচয়)",
};
export const nm = (name) => (locale.value === "bn" && NAMES[name]) || name || "";
export const KINDS = {
  expense: ["Expense", "খরচ"], pos_sale: ["POS sale", "দোকানে বিক্রি"], web_sale: ["Website sale", "অনলাইন বিক্রি"], customer_payment: ["Received from customer", "কাস্টমারের কাছ থেকে পাওয়া"], refund: ["Refund to customer", "কাস্টমারকে টাকা ফেরত"], return: ["Sales return", "বিক্রি ফেরত"],
  purchase: ["Purchase", "মাল কেনা"], supplier_payment: ["Paid to supplier", "সাপ্লায়ারকে দেওয়া"], courier: ["Received from courier", "কুরিয়ারের কাছ থেকে পাওয়া"], transfer: ["Transfer", "টাকা সরানো"], owner_in: ["Owner's investment", "মালিক টাকা দিলেন"], owner_out: ["Owner's drawings", "মালিক টাকা নিলেন"],
  loan_in: ["Loan received", "ধার নেওয়া"], loan_back: ["Loan repayment", "ধার শোধ"], furniture: ["Furniture purchase", "ফার্নিচার কেনা"], other_income: ["Other income", "অন্যান্য আয়"], stock_change: ["Stock adjustment", "স্টক সংশোধন"], cash_count: ["Cash count", "টাকা গোনা"],
  write_off: ["Due written off", "বাকি ছেড়ে দেওয়া"], opening: ["Opening balance", "শুরুর ব্যালেন্স"], journal: ["Journal voucher", "জার্নাল ভাউচার"],
};
export const kind = (key) => say(...(KINDS[key] || [key, key]));

/** A table as a file Excel opens, also with Bangla in it */
export function download(name, rows) {
  // a cell that starts like a formula is kept as text
  const cell = (v) => `"${(typeof v === "string" && /^[=+\-@\t]/.test(v) ? `'${v}` : String(v ?? "")).replace(/"/g, '""')}"`;
  const link = document.createElement("a");
  link.href = URL.createObjectURL(new Blob(["\ufeff" + rows.map((r) => r.map(cell).join(",")).join("\r\n")], { type: "text/csv;charset=utf-8" }));
  link.download = `${name}.csv`;
  link.click();
  setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}

const safe = (text) => String(text ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c]);
/** One voucher on paper, with the places to sign */
export function print_voucher(e, accounts, shop) {
  const name = (id) => nm(accounts.find((a) => a.id === id)?.name);
  const rows = [...e.lines].sort((a, b) => b.debit - a.debit).map((l) => `<tr><td${l.credit ? ' style="padding-left:36px"' : ""}>${safe(name(l.account))}</td><td class="r">${l.debit ? tk(l.debit) : ""}</td><td class="r">${l.credit ? tk(l.credit) : ""}</td></tr>`).join("");
  const sum = tk(e.lines.reduce((n, l) => n + l.debit, 0));
  const frame = document.createElement("iframe");
  frame.style.cssText = "position:fixed;width:0;height:0;border:0;visibility:hidden";
  frame.srcdoc = `<!doctype html><meta charset="utf-8"><title>${safe(e.voucher)}</title><style>
    @page { size: A5 landscape; margin: 12mm } body { margin: 0; font: 13px/1.5 "Segoe UI", "Hind Siliguri", Arial, sans-serif; color: #000 } h1 { margin: 0; font-size: 19px; text-align: center } .c { text-align: center; margin-bottom: 12px }
    .t { display: flex; justify-content: space-between; margin-bottom: 10px } table { width: 100%; border-collapse: collapse } th, td { padding: 6px 9px; border: 1px solid #777; text-align: left } .r { text-align: right } .s { display: flex; justify-content: space-between; margin-top: 56px } .s span { width: 28%; border-top: 1px solid #000; padding-top: 4px; text-align: center }
  </style><h1>${safe(shop)}</h1><div class="c">${safe(kind(e.kind))}</div><div class="t"><span>${say("Voucher no.", "ভাউচার নং")}: <b>${safe(e.voucher)}</b></span><span>${say("Date", "তারিখ")}: ${safe(day(e.date))}</span></div>
  ${e.person ? `<div>${say("Name", "নাম")}: ${safe(e.person)}</div>` : ""}${e.memo ? `<div>${say("Note", "নোট")}: ${safe(nm(e.memo))}</div>` : ""}<br>
  <table><tr><th>${say("Account", "অ্যাকাউন্ট")}</th><th class="r">${say("Debit", "ডেবিট")}</th><th class="r">${say("Credit", "ক্রেডিট")}</th></tr>${rows}<tr><th>${say("Total", "মোট")}</th><th class="r">${sum}</th><th class="r">${sum}</th></tr></table>
  <div class="s"><span>${say("Prepared by", "প্রস্তুতকারী")}</span><span>${say("Received by", "গ্রহণকারী")}</span><span>${say("Approved by", "অনুমোদনকারী")}</span></div>`;
  frame.onload = () => {
    frame.contentWindow.onafterprint = () => setTimeout(() => frame.remove(), 200);
    frame.contentWindow.focus();
    frame.contentWindow.print();
  };
  document.body.appendChild(frame);
}
