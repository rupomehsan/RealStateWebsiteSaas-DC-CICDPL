/** The sums of the profit calculator. No page code in here, so the numbers can be checked on their own. */
const n = (value) => Math.max(0, Number(value) || 0);
const add = (list, pick) => list.reduce((sum, item) => sum + pick(item), 0);
export const DISCOUNTS = [0, 5, 10, 15, 20, 25, 30];
export const MARKUPS = [20, 30, 40, 50, 60, 70, 80, 100];
export const SPEEDS = [50, 75, 100, 125, 150, 200];

export function calculate(plan) {
  const setup = add(plan.setup, (r) => n(r.amount));
  const cash_cost = add(plan.monthly, (r) => n(r.amount));
  const wear = n(plan.years) ? setup / (n(plan.years) * 12) : 0;
  const total = cash_cost + wear;
  const extra = n(plan.extra);
  const off = Math.min(90, n(plan.discount)) / 100;
  const goods = plan.products.filter((p) => n(p.cost) > 0);
  const missing = plan.products.filter((p) => !(n(p.cost) > 0) && (n(p.sold) || n(p.stock)));   // cannot be counted
  const pieces = add(goods, (p) => n(p.sold));
  const stock = add(goods, (p) => n(p.stock));
  const goods_worth = add(goods, (p) => n(p.stock) * n(p.cost));
  const share = pieces ? total / pieces : 0;
  const wanted = pieces ? n(plan.target) / pieces : 0;

  const products = goods.map((p, i) => {
    const cost = n(p.cost);
    const floor = cost + extra + share;
    const advised = Math.ceil((floor + wanted) / 10) * 10;
    const list = n(p.price) || advised;
    const price = list * (1 - off);
    return {
      key: i, name: p.name, cost, sold: n(p.sold), stock: n(p.stock), floor, advised, list, price, own: n(p.price) > 0,
      left: price - cost - extra, real: price - floor, markup: ((price - cost) / cost) * 100, margin: price ? ((price - cost) / price) * 100 : 0,
      month: (price - cost - extra) * n(p.sold),
    };
  });

  // a month of `sales` times the usual number of pieces, with `cut` (0-1) off the listed prices
  const listed = add(products, (p) => p.list * p.sold);
  const bought = add(products, (p) => (p.cost + extra) * p.sold);
  const month = (cut, sales = 1) => (listed * (1 - cut) - bought) * sales - total;
  const left = (cut) => (pieces ? (listed * (1 - cut) - bought) / pieces : 0);
  const even = (each, goal = 0) => (each > 0 ? Math.ceil((total + goal) / each - 1e-9) : null);

  const profit = month(off);
  const full = month(0);
  const cash = profit + wear;
  const all = {
    sales: add(products, (p) => p.price * p.stock), goods: goods_worth, extra: extra * stock, months: pieces ? stock / pieces : null,
  };
  all.cost = all.months === null ? 0 : all.months * cash_cost;
  all.left = all.sales - all.goods - all.extra - all.cost;

  return {
    ready: pieces > 0, missing: missing.map((p) => p.name || "?"), setup, cash_cost, wear, total, extra, pieces, stock, goods_worth, invested: setup + goods_worth, share, products, profit, cash,
    sales: listed * (1 - off), goods_sold: add(products, (p) => p.cost * p.sold), extra_sold: extra * pieces, given: listed * off,
    left: left(off), even: even(left(off)), cash_even: left(off) > 0 ? Math.ceil(cash_cost / left(off) - 1e-9) : null,
    // the biggest discount on everything that still leaves no loss
    limit: listed ? Math.max(0, (full / listed) * 100) : 0,
    payback: cash > 0 && setup ? setup / cash : null,
    all,
    discounts: DISCOUNTS.map((d) => ({ d, price: pieces ? (listed * (1 - d / 100)) / pieces : 0, left: left(d / 100), profit: month(d / 100), even: even(left(d / 100)), same: full > 0 ? even(left(d / 100), full) : null })),
    speeds: SPEEDS.map((s) => ({ s, pieces: Math.round((pieces * s) / 100), profit: month(off, s / 100) })),
    markups: MARKUPS.map((m) => {
      const each = pieces ? add(products, (p) => p.cost * p.sold) / pieces : 0;
      const gain = (each * m) / 100 - extra;
      return { m, price: each * (1 + m / 100), margin: (m / (100 + m)) * 100, left: gain, profit: gain * pieces - total, even: even(gain) };
    }),
  };
}

/** What to do, worst first: { tone: "bad" | "warn" | "good" | "info", id, ...numbers } */
export function advise(plan, r) {
  const list = [];
  const push = (tone, id, more = {}) => list.push({ tone, id, ...more });
  const under = r.products.filter((p) => p.sold && p.real < -0.5);
  if (r.missing.length) push("bad", "no_cost", { names: r.missing.join(", ") });
  if (r.left <= 0) push("bad", "each_loses", { amount: -r.left });
  else if (r.profit < -0.5) push("bad", "loss", { amount: -r.profit, more: r.even - r.pieces, raise: Math.ceil(-r.profit / r.pieces / (1 - n(plan.discount) / 100)) });
  if (n(plan.discount) > r.limit) push("bad", "discount_over", { limit: r.limit });
  if (under.length && r.left > 0) push("warn", "under_floor", { names: under.map((p) => p.name).filter(Boolean).join(", "), count: under.length });
  if (r.all.months !== null && r.all.months > 6) push("warn", "slow_stock", { months: r.all.months });
  if (r.stock && r.all.months !== null && r.all.months < 1) push("warn", "low_stock", { months: r.all.months });
  for (const key of ["ads", "pay"]) {
    if (!plan.monthly.some((m) => m.key === key && n(m.amount))) push("warn", key === "ads" ? "no_ads" : "no_pay");
  }
  if (r.profit > 0 && r.profit < r.total * 0.2) push("warn", "thin", { amount: r.profit });
  if (r.profit >= r.total * 0.2 && r.profit > 0) push("good", "healthy", { amount: r.profit });
  if (r.payback) push("info", "payback", { months: r.payback });
  if (r.goods_sold) push("info", "restock", { amount: r.goods_sold });
  if (r.cash_cost) push("info", "reserve", { amount: r.cash_cost * 3 });
  if (r.left > 0) push("info", "ads_rule", { pieces: Math.ceil(1000 / r.left) });
  return list;
}
