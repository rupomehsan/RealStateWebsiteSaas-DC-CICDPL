/** Opening WhatsApp and Messenger with the customer's order (Basic and Medium storefronts). */
import { t } from "./i18n.js";
import "./landing-en.js";

/** "01712-345678", "+880 1712…", "https://wa.me/880…" or "0171…, 0181…" → 8801712345678; "" when it is no phone number. */
export function waNumber(raw) {
  const text = String(raw ?? "").replace(/[০-৯]/g, (d) => "০১২৩৪৫৬৭৮৯".indexOf(d));
  const link = text.match(/(?:wa\.me\/|phone=)\+?(\d+)/i);
  const num = (link ? link[1] : text.split(/[,;/]/)[0].replace(/\D/g, "")).replace(/^00/, "");
  if (/^01\d{9}$/.test(num)) return `88${num}`;
  if (/^1[3-9]\d{8}$/.test(num)) return `880${num}`;
  return num.length >= 8 && num.length <= 15 && !num.startsWith("0") ? num : "";
}

/** The page's name or id in any Facebook, Messenger or m.me address (or just the name) → "" when there is none. */
export function messengerPage(raw) {
  const text = String(raw ?? "").trim();
  if (/^[\w.-]{3,}$/.test(text) && !/\.(com|me)$/i.test(text)) return text;
  const id = text.match(/facebook\.com\/profile\.php\?(?:.*&)?id=(\d+)/i) || text.match(/facebook\.com\/(?:pages|people|p)\/[^?#]*?(\d{6,})\/?(?:[?#]|$)/i);
  if (id) return id[1];
  const page = (text.match(/messages\/(?:e2ee\/)?t\/([\w.-]+)/i) || text.match(/(?:m\.me|(?:facebook|fb|messenger)\.com(?:\/t)?)\/([\w.-]+)/i))?.[1] ?? "";
  return /^(messages|pages|people|p|t|groups|share|sharer|watch|reel|events|marketplace|login|home\.php|profile\.php)$/i.test(page) ? "" : page;
}

/**
 * The order as text. No emoji on purpose: the way from wa.me to WhatsApp on a computer turns them into "�".
 * lines: [{ name, qty, price }], delivery: label or "", form: { name, phone, address, notes }
 */
export function orderText({ shop, lines, delivery = "", discount = 0, total = 0, form = {}, short = false }) {
  const out = short ? [] : [t("আসসালামু আলাইকুম! *{shop}* থেকে অর্ডার করতে চাই।", { shop }), ""];
  if (!lines.length) return [...out.slice(0, 1), t("প্রোডাক্ট সম্পর্কে জানতে চাই।")].join("\n");

  out.push(t("*আমার অর্ডার:*"), ...lines.map((l) => `• ${l.name} × ${l.qty} = ৳${l.qty * l.price}`), "");
  if (delivery) out.push(`${t("ডেলিভারি")}: ${delivery}`);
  if (discount > 0) out.push(`${t("অর্ডারের ছাড়")}: -৳${discount}`);
  out.push(t("*সর্বমোট: ৳{total}*", { total }));

  const info = [[t("নাম"), form.name], [t("মোবাইল"), form.phone], [t("ঠিকানা"), form.address], [t("নির্দেশনা"), form.notes]].filter(([, v]) => String(v ?? "").trim());
  if (info.length) out.push("", ...info.map(([label, v]) => `${label}: ${String(v).trim()}`));
  if (!short) out.push("", t("অনুগ্রহ করে আমার অর্ডারটি কনফার্ম করুন। ধন্যবাদ!"));
  return out.join("\n");
}

const isMobile = () => /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);

/** Must run inside the click itself, or the browser blocks the new tab. The shop stays open in its own tab. */
function open(url) {
  if (isMobile()) return void (window.location.href = url);            // hands over to the app
  const tab = window.open(url, "_blank");
  if (tab) tab.opener = null;
  else window.location.href = url;
}

export function openWhatsApp(number, text) {
  open(`https://wa.me/${number}?text=${encodeURIComponent(text)}`);
}

/** Messenger takes a ready text only up to about 2,000 characters of link (a Bangla letter is 9), so the text is copied too. */
export function openMessenger(page, text, shortText) {
  const fits = [text, shortText].map((t) => encodeURIComponent(t)).find((t) => t.length <= 1900);
  open(`https://m.me/${page}${fits ? `?text=${fits}` : ""}`);
}

/** Copies at once, before the new tab takes the focus. */
export function copyText(text) {
  const area = document.createElement("textarea");
  area.value = text;
  area.setAttribute("readonly", "");
  area.style.cssText = "position:fixed;top:0;left:0;opacity:0";
  document.body.appendChild(area);
  area.select();
  area.setSelectionRange(0, text.length);
  let done = false;
  try { done = document.execCommand("copy"); } catch { /* not allowed here */ }
  area.remove();
  if (!done) navigator.clipboard?.writeText(text).catch(() => {});
  return done || Boolean(navigator.clipboard);
}
