/** Money and receipts of the counter (POS) */
export const METHOD = { cash: "Cash", bkash: "bKash", nagad: "Nagad", rocket: "Rocket", card: "Card" };
export const taka = (n) => "৳" + Number(n || 0).toLocaleString("en-IN", { maximumFractionDigits: 2 });
export const clock = (iso) => new Date(iso).toLocaleString("en-GB", { timeZone: "Asia/Dhaka", day: "2-digit", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit", hour12: true });
export const words = (options) => Object.entries(options || {}).map(([name, value]) => `${name}: ${value}`).join(", ");

const safe = (text) => String(text ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c]);

/** Prints on an 80 mm receipt printer (or any other) without leaving the page */
export function print_receipt(sale, shop) {
  const line = (label, value, cls = "") => `<tr class="${cls}"><td>${safe(label)}</td><td class="r">${safe(value)}</td></tr>`;
  const place = sale.outlet?.address || shop.address;
  const phone = sale.outlet?.contact_number_1 || shop.phone;
  const html = `<!doctype html><meta charset="utf-8"><title>${safe(sale.number)}</title><style>
    @page { size: 80mm auto; margin: 3mm } * { box-sizing: border-box } body { width: 72mm; margin: 0 auto; font: 12px/1.45 "Segoe UI", "Hind Siliguri", Arial, sans-serif; color: #000 }
    h1 { font-size: 17px; margin: 0; text-align: center } .c { text-align: center } .r { text-align: right; white-space: nowrap } table { width: 100%; border-collapse: collapse } td { padding: 1px 0; vertical-align: top }
    hr { border: 0; border-top: 1px dashed #000; margin: 6px 0 } .big td { font-size: 15px; font-weight: 700; padding-top: 3px } small { font-size: 11px } .void { border: 2px solid #000; font-weight: 700; text-align: center; padding: 3px; margin: 6px 0 }
  </style><h1>${safe(shop.name)}</h1><div class="c">${safe(sale.outlet?.title || "")}${sale.outlet?.title ? "<br>" : ""}${safe(place || "")}${phone ? `<br>${safe(phone)}` : ""}</div><hr>
  <table>${line("Receipt", sale.number)}${line("Date", clock(sale.time))}${sale.by ? line("Served by", sale.by) : ""}${sale.phone ? line(sale.customer, sale.phone) : ""}</table>${sale.returned ? '<div class="void">RETURNED</div>' : ""}<hr>
  <table>${sale.items.map((i) => `<tr><td colspan="2">${safe(i.name)}${i.options ? `<br><small>${safe(words(i.options))}</small>` : ""}</td></tr>${line(`${i.quantity} × ${taka(i.price)}`, taka(i.total))}`).join("")}</table><hr>
  <table>${line("Subtotal", taka(sale.subtotal))}${sale.discount ? line("Discount", "−" + taka(sale.discount)) : ""}${sale.vat ? line("VAT", taka(sale.vat)) : ""}${sale.round_off ? line("Rounding", taka(sale.round_off)) : ""}${line("Total", taka(sale.total), "big")}
  ${sale.payments.map((p) => line((METHOD[p.method] || p.method) + (p.amount < 0 ? " (refund)" : ""), taka(p.amount))).join("")}${sale.change ? line("Change", taka(sale.change)) : ""}${sale.due ? line("Due", taka(sale.due), "big") : ""}</table><hr>
  ${sale.note ? `<div>${safe(sale.note)}</div><hr>` : ""}<div class="c">Thank you! Please come again.</div>`;

  const frame = document.createElement("iframe");
  frame.style.cssText = "position:fixed;width:0;height:0;border:0;visibility:hidden";
  frame.srcdoc = html;
  frame.onload = () => {
    frame.contentWindow.onafterprint = () => setTimeout(() => frame.remove(), 200);
    frame.contentWindow.focus();
    frame.contentWindow.print();
  };
  document.body.appendChild(frame);
}
