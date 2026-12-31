/**
 * What the dashboard can show. The numbers come from Modules/Management/Dashboard/Actions/GetAllDashboardData.php, which
 * leaves out every part this package or user may not see; an entry without its part simply does not appear.
 *
 * CARDS: the first 12 that have a number are shown, so a smaller package gets the later ones in place of money and stock.
 *   get(d) => { value, before?, spark?, hint? }   before = the same number in the period before
 *   less   => going down is the good direction
 */
import { nm, say, tk } from "../AccountManagement/Books/books.js";

const n = (v) => Number(v || 0).toLocaleString("en-IN");
const now = () => say("Right now", "এই মুহূর্তে");

export const CARDS = [
  { key: "sales", title: ["Sales", "বিক্রি"], icon: "fa-solid fa-bag-shopping", tone: "primary", to: "AllOrder", get: ({ orders: o }) => o && { value: tk(o.sales), now: o.sales, before: o.sales_before, spark: o.line.sales } },
  { key: "income", title: ["Income", "আয়"], icon: "fa-solid fa-arrow-trend-up", tone: "success", to: "BooksProfit", get: ({ money: m }) => m && { value: tk(m.income), now: m.income, before: m.income_before, spark: m.line.income } },
  { key: "expense", title: ["Expense", "খরচ"], icon: "fa-solid fa-money-bill-wave", tone: "danger", to: "BooksExpenseReport", less: true, get: ({ money: m }) => m?.line.expense && { value: tk(m.expense), now: m.expense, before: m.expense_before, spark: m.line.expense } },
  { key: "profit", title: ["Profit", "লাভ"], icon: "fa-solid fa-sack-dollar", tone: "violet", to: "BooksProfit", get: ({ money: m }) => m?.line.expense && { value: tk(m.profit), now: m.profit, before: m.profit_before, spark: m.line.income.map((v, i) => v - m.line.expense[i]) } },
  { key: "orders", title: ["Orders", "অর্ডার"], icon: "fa-solid fa-receipt", tone: "info", to: "AllOrder", get: ({ orders: o }) => o && { value: n(o.count), now: o.count, before: o.count_before, spark: o.line.count } },
  { key: "waiting", title: ["Waiting orders", "অপেক্ষায় থাকা অর্ডার"], icon: "fa-solid fa-hourglass-half", tone: "warning", to: "AllOrder", get: ({ orders: o }) => o && { value: n(o.waiting), hint: say("Not confirmed yet", "এখনো কনফার্ম হয়নি") } },
  { key: "average", title: ["Average order", "গড় অর্ডার"], icon: "fa-solid fa-scale-balanced", tone: "neutral", get: ({ orders: o }) => o && { value: tk(Math.round(o.count ? o.sales / o.count : 0)), now: o.count ? o.sales / o.count : 0, before: o.count_before ? o.sales_before / o.count_before : 0 } },
  { key: "customers", title: ["New customers", "নতুন কাস্টমার"], icon: "fa-solid fa-user-plus", tone: "success", to: ["CrmCustomers", "AllCustomer"], get: ({ customers: c }) => c && { value: n(c.new), now: c.new, before: c.new_before, spark: c.line } },
  { key: "money", title: ["Cash and bank", "ক্যাশ ও ব্যাংক"], icon: "fa-solid fa-wallet", tone: "primary", to: "BooksHome", get: ({ balances: b }) => b && { value: tk(Math.round(b.money)), hint: now() } },
  { key: "due", title: ["To collect", "পাওনা টাকা"], icon: "fa-solid fa-hand-holding-dollar", tone: "warning", to: "BooksReceivable", get: ({ balances: b }) => b && { value: tk(b.courier + b.customers), hint: say(`Courier ${tk(b.courier)}, customers ${tk(b.customers)}`, `কুরিয়ার ${tk(b.courier)}, কাস্টমার ${tk(b.customers)}`) } },
  { key: "stock", title: ["Stock value", "স্টকের দাম"], icon: "fa-solid fa-warehouse", tone: "info", to: "AllProductStock", get: ({ stock: s }) => s && { value: tk(Math.round(s.worth)), hint: say("At buying price", "কেনা দামে") } },
  { key: "low", title: ["Low stock", "স্টক কম"], icon: "fa-solid fa-triangle-exclamation", tone: "danger", to: "AllProductStock", get: ({ stock: s }) => s && { value: n(s.low), hint: say("Products running out", "যে পণ্য শেষ হয়ে আসছে") } },
  { key: "way", title: ["On the way", "পথে আছে"], icon: "fa-solid fa-truck-fast", tone: "info", to: "AllOrder", get: ({ orders: o }) => o && { value: n(o.on_way), hint: say("With the courier", "কুরিয়ারের কাছে") } },
  { key: "delivered", title: ["Delivered", "ডেলিভারি হয়েছে"], icon: "fa-solid fa-circle-check", tone: "success", to: "AllOrder", get: ({ orders: o }) => o && { value: n(o.states.delivered), now: o.states.delivered || 0, before: o.states_before.delivered || 0 } },
  { key: "dead", title: ["Cancelled and returned", "বাতিল ও ফেরত"], icon: "fa-solid fa-rotate-left", tone: "danger", to: "AllOrder", less: true, get: ({ orders: o }) => o && { value: n((o.states.cancelled || 0) + (o.states.returned || 0)), now: (o.states.cancelled || 0) + (o.states.returned || 0), before: (o.states_before.cancelled || 0) + (o.states_before.returned || 0) } },
  { key: "preparing", title: ["Being prepared", "তৈরি হচ্ছে"], icon: "fa-solid fa-box-open", tone: "violet", to: "AllOrder", get: ({ orders: o }) => o && { value: n(o.preparing), hint: say("Confirmed, not sent yet", "কনফার্ম হয়েছে, পাঠানো হয়নি") } },
  { key: "reviews", title: ["Reviews", "রিভিউ"], icon: "fa-solid fa-star", tone: "warning", to: "AllReview", get: ({ reviews: r }) => r && { value: n(r.count), hint: say(`Average ${r.average} of 5`, `গড়ে ৫-এর মধ্যে ${r.average}`) } },
  { key: "products", title: ["Products", "পণ্য"], icon: "fa-solid fa-box", tone: "primary", to: "AllProduct", get: ({ products: p }) => p && { value: n(p.count), hint: say("Active in the shop", "দোকানে চালু আছে") } },
  { key: "users", title: ["Staff accounts", "স্টাফ অ্যাকাউন্ট"], icon: "fa-solid fa-users", tone: "neutral", to: "AllUser", get: ({ users: u }) => u && { value: n(u.count), hint: say("Can log in", "লগইন করতে পারেন") } },
];

/** What waits for somebody: key => text, icon, colour, page */
export const TODO = {
  pending: [["Orders to confirm", "কনফার্ম করার অর্ডার"], "fa-solid fa-receipt", "warning", "AllOrder"],
  low: [["Products low in stock", "স্টক কমে যাওয়া পণ্য"], "fa-solid fa-triangle-exclamation", "danger", "AllProductStock"],
  follow: [["Customers to call today", "আজ ফোন দেওয়ার কাস্টমার"], "fa-solid fa-phone", "primary", "CrmFollowUps"],
  unfinished: [["Unfinished orders", "শেষ না করা অর্ডার"], "fa-solid fa-cart-shopping", "info", "MarketingUnfinished"],
  messages: [["Messages to answer", "উত্তর দেওয়ার মেসেজ"], "fa-solid fa-envelope", "violet", "CrmMessages"],
  reviews: [["Reviews to approve", "অনুমোদনের অপেক্ষায় রিভিউ"], "fa-solid fa-star", "warning", "AllReview"],
  purchases: [["Purchases not received yet", "যে মাল এখনো আসেনি"], "fa-solid fa-cart-flatbed", "info", "AllProductPurchaseOrder"],
  monthly: [["Monthly expenses to enter", "লেখা বাকি মাসিক খরচ"], "fa-solid fa-calendar-days", "danger", "BooksMonthly"],
};

export const ACTIONS = [
  { title: ["New sale (POS)", "নতুন বিক্রি (POS)"], icon: "fa-solid fa-cash-register", tone: "primary", to: "Pos", needs: "pos-view" },
  { title: ["New order", "নতুন অর্ডার"], icon: "fa-solid fa-receipt", tone: "info", to: "CreateOrder", needs: "order-create" },
  { title: ["Add product", "পণ্য যোগ করুন"], icon: "fa-solid fa-box", tone: "success", to: "CreateProduct", needs: "product-create" },
  { title: ["Write an expense", "খরচ লিখুন"], icon: "fa-solid fa-money-bill-wave", tone: "danger", to: "BooksExpense", query: { new: 1 }, needs: "expense-create" },
  { title: ["Purchases", "মাল কেনা"], icon: "fa-solid fa-cart-flatbed", tone: "violet", to: "AllProductPurchaseOrder", needs: "product-purchase-order-view" },
  { title: ["Site settings", "সাইট সেটিংস"], icon: "fa-solid fa-sliders", tone: "warning", to: "AdminSiteSettings", needs: "settings-edit" },
];

export const STATES = {
  pending: [["Pending", "অপেক্ষায়"], "warning"], confirmed: [["Confirmed", "কনফার্ম"], "info"], processing: [["Processing", "প্রসেসিং"], "primary"], shipped: [["Shipped", "পাঠানো হয়েছে"], "violet"],
  delivered: [["Delivered", "ডেলিভারি হয়েছে"], "success"], cancelled: [["Cancelled", "বাতিল"], "danger"], returned: [["Returned", "ফেরত"], "neutral"],
};
export const SOURCES = { website: ["Website", "ওয়েবসাইট"], pos: ["Shop counter (POS)", "দোকান (POS)"], mobile: ["Mobile", "মোবাইল"], whatsapp: ["WhatsApp", "WhatsApp"], phone: ["Phone", "ফোন"] };
export const cost = (name) => (name === "goods" ? say("Buying price of goods sold", "বিক্রি হওয়া মালের কেনা দাম") : nm(name));
export { n, say, tk };
