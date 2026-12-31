import { get, say, shop, tk } from "../../AccountManagement/Books/books.js";

const pick = (map, key) => (map[key] ? say(...map[key]) : key || "");
const SEGMENTS = { new: ["New", "নতুন"], regular: ["Regular", "নিয়মিত"], away: ["Not seen for long", "অনেকদিন আসেনি"], none: ["No order yet", "এখনো কেনেনি"], due: ["Has a due", "বাকি আছে"] };
const TOPICS = { question: ["Question", "প্রশ্ন"], complaint: ["Complaint", "অভিযোগ"], wholesale: ["Wholesale", "পাইকারি"], other: ["Other", "অন্যান্য"] };
const STAGES = { not_served: ["New", "নতুন"], in_progress: ["In progress", "চলছে"], served: ["Done", "শেষ"] };
const STATES = { pending: ["Pending", "অপেক্ষমাণ"], confirmed: ["Confirmed", "কনফার্ম"], processing: ["Processing", "প্রস্তুত হচ্ছে"], shipped: ["Shipped", "পাঠানো হয়েছে"], delivered: ["Delivered", "ডেলিভারি হয়েছে"], cancelled: ["Cancelled", "বাতিল"], returned: ["Returned", "ফেরত"] };
const FROM = { shop: ["Shop counter", "দোকান"], website: ["Website", "ওয়েবসাইট"], facebook: ["Facebook", "Facebook"] };
export const SEGMENT_KEYS = Object.keys(SEGMENTS);
export const STAGE_KEYS = Object.keys(STAGES);
export const segment = (k) => pick(SEGMENTS, k);
export const topic = (k) => pick(TOPICS, k);
export const stage = (k) => pick(STAGES, k);
export const state = (k) => pick(STATES, k);
export const from = (k) => pick(FROM, k);
export const seg_class = (k) => ({ regular: "is-success", new: "is-info", away: "is-warning", due: "is-danger" })[k] || "";
export const state_class = (k) => ({ delivered: "is-success", pending: "is-warning", confirmed: "is-info", processing: "is-info", shipped: "is-info", cancelled: "is-danger", returned: "is-danger" })[k] || "";
export const stage_class = (k) => ({ not_served: "is-warning", in_progress: "is-info", served: "is-success" })[k] || "";

export const tel = (phone) => `tel:${String(phone || "").replace(/[^\d+]/g, "")}`;
/** WhatsApp wants the country in front: 01712… becomes 8801712… */
export const whatsapp = (phone, text = "") => {
  const digits = String(phone || "").replace(/\D/g, "");
  return digits ? `https://wa.me/${/^01\d{9}$/.test(digits) ? `88${digits}` : digits}${text ? `?text=${encodeURIComponent(text)}` : ""}` : null;
};

/* ready texts: {নাম} or {name}, {দোকান} or {shop}, {বাকি} or {due} */
let texts = null;
export const ready_texts = async () => (texts ??= (await get("/crm/settings")).texts);
export const forget_texts = () => (texts = null);
export const fill = (text, customer) => {
  const words = { name: customer.name || "", shop: shop(), due: tk(customer.due || 0) };
  // without a name no space is left before the comma
  return text.replace(/( ?)\{(নাম|name|দোকান|shop|বাকি|due)\}/g, (_, gap, key) => {
    const word = words[{ নাম: "name", দোকান: "shop", বাকি: "due" }[key] || key];
    return word ? gap + word : "";
  });
};
