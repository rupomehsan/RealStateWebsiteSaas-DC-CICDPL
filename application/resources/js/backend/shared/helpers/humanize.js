/**
 * Turn identifiers into readable labels.
 *   humanize("BlogCategory")    -> "Blog Category"
 *   humanize("blog_category_id")-> "Blog Category ID"
 *   humanize("created_at")      -> "Created At"
 * Strings that already contain spaces are returned as written, so
 * hand-written labels ("Roles & Permissions") keep their casing.
 */
const ACRONYMS = new Set(["id", "url", "uuid", "api", "csv", "seo", "ip", "sku"]);

// Names the shop owner knows differently: Upazila and Thana are called "Station" in the admin
const ALIASES = { upazila: "Station", thana: "Station" };

/** Names of columns and boxes as a shop owner would say them (their Bangla is in plugins/i18n/phrases.js) */
const NAMES = {
  "is active": "Active",
  "is published": "Show on the website",
  "is featured": "Featured",
  "is verified": "Verified",
  "is ordered": "Already ordered",
  "is available": "Available",
  "valid": "Active",
  "display order": "Position (1 comes first)",
  "sort order": "Position (1 comes first)",
  "serial": "Position (1 comes first)",
  "step number": "Step",
  "alt text": "Picture description (for Google)",
  "banner image": "Picture for computers",
  "banner image mobile": "Picture for phones",
  "btn text": "Button text",
  "btn link": "Button opens",
  "url": "Link",
  "external url": "Link to another site",
  "facebook url": "Facebook link",
  "twitter url": "X (Twitter) link",
  "linkedin url": "LinkedIn link",
  "background color": "Background colour",
  "color": "Colour",
  "bn name": "Name in Bangla",
  "bio": "About the person",
  "avatar": "Photo",
  "customer image": "Customer's photo",
  "thumbnail": "Small picture",
  "thumbnail image": "Main picture",
  "gallery": "More pictures",
  "reading time": "Minutes to read",
  "publish date": "Publish on",
  "scheduled at": "Publish later at",
  "show on top": "Keep at the top",
  "allow comments": "Readers may comment",
  "meta title": "Title in Google",
  "meta description": "Text in Google",
  "meta keyword": "Search words",
  "meta keywords": "Search words",
  "code": "Code",
  "discount value": "Discount",
  "discount type": "Kind of discount",
  "minimum order amount": "Smallest order it works for (৳)",
  "maximum discount amount": "Largest discount (৳)",
  "applicable categories": "Only for these categories",
  "max usage": "How often it can be used in all",
  "current usage": "Used so far",
  "max usage per customer": "How often per customer",
  "valid from": "Starts on",
  "valid until": "Ends on",
  "verified purchase": "Really bought it",
  "helpful count": "Found it helpful",
  "unhelpful count": "Did not find it helpful",
  "admin response": "Your reply",
  "admin response date": "Reply date",
  "review text": "Review",
  "testimonial text": "What the customer said",
  "total orders": "Orders so far",
  "total spent": "Spent so far (৳)",
  "lifetime discount": "Discount so far (৳)",
  "loyalty points": "Reward points",
  "last order date": "Last order",
  "contact number 1": "Phone 1",
  "contact number 2": "Phone 2",
  "contact number 3": "Phone 3",
  "order number": "Order no.",
  "order status": "Order status",
  "payment status": "Payment status",
  "payment method": "Paid by",
  "shipping charge": "Delivery charge (৳)",
  "delivery charge": "Delivery charge (৳)",
  "special notes": "Customer's note",
  "admin notes": "Your note (the customer does not see it)",
  "admin note": "Your note (the customer does not see it)",
  "ip address": "IP address",
  "source": "Where it came from",
  "trx": "Transaction no.",
  "expense amt": "Amount (৳)",
  "expense for": "Paid to",
  "reference no": "Receipt no.",
  "trans date": "Date",
  "trans type": "Kind",
  "orderpayment": "Order payment",
  "purchasepayment": "Purchase payment",
  "payment by": "Paid by",
  "round off": "Rounding",
  "subtax ids": "Taxes in this group",
  "group bit": "Is a group of taxes",
  "remarks": "Note",
  "host": "Mail server",
  "port": "Port",
  "mail from name": "Sender's name",
  "mail from email": "Sender's e-mail",
  "api endpoint": "API address",
  "sender": "Sender",
  "serve status": "Answered",
  "ticket status": "State",
  "support taken by": "Handled by",
  "next date": "Contact again on",
  "contact history status": "Result",
  "supplier type": "Kind of supplier",
  "created at": "Added on",
  "category name": "Category name",
  "parent category name": "Under category",
  "regular price": "Price (৳)",
  "sales price": "Discount price (৳)",
  "quantity": "Stock",
};
/** The same for the pages of the menu */
const PAGES = {
  "terms and policy": "Terms and policies",
  "about page": "About us",
  "custom page": "Extra pages",
  "promotional banner": "Offer banner / popup",
  "side banner": "Side banner",
  "outlet": "Showrooms",
  "video gallery": "Videos",
  "flag": "Product labels (New, Hot …)",
  "product model": "Models",
  "product warranty": "Warranty",
  "product question answer": "Customer questions",
  "supplier source type": "Kinds of supplier",
  "customer source type": "Where customers come from",
  "customer category": "Customer groups",
  "customer contact history": "Contact history",
  "customer next contact date": "Contact again",
  "contact request": "Messages",
  "subscribed user": "Newsletter list",
  "support ticket": "Support requests",
  "push notification": "Phone notifications",
  "sms template": "SMS texts",
  "sms history": "Sent SMS",
  "email template": "E-mail texts",
  "sms gateway": "SMS account",
  "email configure": "E-mail account",
  "payment gateway": "Online payment",
  "config setup": "Business type",
  "order return": "Returns",
  "order refund": "Refunds",
  "order exchange": "Exchanges",
  "accounts configuration": "Account settings",
  "account subsidiary ledger": "Accounts",
  "account transaction": "Transactions",
  "account group": "Account groups",
  "account type": "Account types",
  "payment type": "Ways of paying",
  "payment voucher": "Payment vouchers",
  "money deposit": "Deposits",
  "money transfer": "Transfers",
  "customer payment": "Received from customers",
  "supplier payment": "Paid to suppliers",
  "purchase payment": "Payments for purchases",
  "configuration management": "Areas & accounts",
  "setting management": "Login & security",
  "crm management": "Customer care",
  "marketing management": "Marketing",
  "website management": "Website",
  "blog management": "Blog",
  "user management": "Users & roles",
  "social login": "Facebook / Google login",
  "google recaptcha": "Robot protection (reCAPTCHA)",
};
/** One of the things of such a page: "Create Showroom", "New product label" */
const SINGLE = {
  "product stock": "Stock", "product purchase order": "Purchases", "pos": "POS",
  "outlet": "Showroom", "flag": "Product label", "product model": "Model", "product warranty": "Warranty", "product question answer": "Customer question", "product supplier": "Supplier",
  "supplier source type": "Kind of supplier", "customer source type": "Customer source", "customer category": "Customer group", "customer next contact date": "Next contact", "contact request": "Message",
  "subscribed user": "Newsletter subscriber", "support ticket": "Support request", "push notification": "Phone notification", "sms template": "SMS text", "email template": "E-mail text", "sms gateway": "SMS account",
  "email configure": "E-mail account", "payment gateway": "Online payment account", "config setup": "Business type", "account subsidiary ledger": "Account", "account transaction": "Transaction", "money deposit": "Deposit",
  "money transfer": "Transfer", "promotional banner": "Offer banner", "custom page": "Extra page", "video gallery": "Video",
};
/** Boxes that share their name with a page, but stand for one of them */
const ONE = {
  "account type": "Account type",
  "account group": "Account group",
  "payment type": "Paid by",
  "customer category": "Customer group",
  "quantity": "Quantity",
  "outlet": "Showroom",
  "flag": "Label",
  "product model": "Model",
};

const words = (text) => String(text).replace(/[_-]+/g, " ").replace(/([a-z0-9])([A-Z])/g, "$1 $2").replace(/\s+/g, " ").trim().toLowerCase();

/** Label of a box: "Enter Banner Image Mobile" -> "Picture for phones", "Select Discount Type" -> "Kind of discount" */
export function friendly(label) {
  const text = String(label ?? "").trim();
  const bare = text.replace(/^(Enter|Select|Upload)\s+/, "");
  const known = ONE[words(bare)] ?? NAMES[words(bare)];
  if (known) return known;
  if (bare === text) return text;                                    // written by hand: stays as it is
  const plain = bare.split(/\s+/).map((word, i) => ALIASES[word.toLowerCase()] ?? (ACRONYMS.has(word.toLowerCase()) || /^(rom|ram|fb|fcm|sms|mlm)$/i.test(word) ? word.toUpperCase() : i ? word.toLowerCase() : word[0].toUpperCase() + word.slice(1)));
  return plain.join(" ");
}

export function humanize(value) {
  if (value === null || value === undefined) return "";
  const text = String(value).trim();
  if (!text) return "";
  if (/\s/.test(text)) return text;
  const known = NAMES[words(text)] ?? SINGLE[words(text)];
  if (known) return known;

  return text
    .replace(/[_-]+/g, " ")
    .replace(/([a-z0-9])([A-Z])/g, "$1 $2")
    .replace(/([A-Z]+)([A-Z][a-z])/g, "$1 $2")
    .split(" ")
    .filter(Boolean)
    .map((word) => ALIASES[word.toLowerCase()] ?? (ACRONYMS.has(word.toLowerCase()) ? word.toUpperCase() : word[0].toUpperCase() + word.slice(1)))
    .join(" ");
}

/** Name of an entry of the menu */
export const page_name = (value) => (/^[A-Z][A-Za-z]*$/.test(value || "") && PAGES[words(value)]) || humanize(value);

/** Humanize every word of a phrase: "Edit BlogCategory" -> "Edit Blog Category". */
export function humanizeWords(value) {
  return String(value ?? "")
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .map((word) => humanize(word))
    .join(" ");
}

/** Naive English plural for UI copy: "Blog Category" -> "Blog Categories". */
export function pluralize(value) {
  const text = String(value ?? "").trim();
  if (!text) return text;
  if (/[^aeiou]y$/i.test(text)) return text.slice(0, -1) + "ies";
  if (/(s|x|z|ch|sh)$/i.test(text)) return text + "es";
  return text + "s";
}

/** Lower-case plural noun for copy such as "No blog categories found". */
export function entityLabel(prefix) {
  return pluralize(humanize(prefix)).toLowerCase();
}

export default humanize;
