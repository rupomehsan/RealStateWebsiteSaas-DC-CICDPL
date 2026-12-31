<template>
  <div class="pos" :class="{ full }">
    <header class="pos-head">
      <h1>POS</h1>
      <span v-if="session" class="open">Register open since {{ clock(session.opened_at) }}</span>
      <div class="acts">
        <button v-if="held.length" type="button" class="btn btn-light btn-sm" @click="dialog = 'held'">On hold ({{ held.length }})</button>
        <button type="button" class="btn btn-light btn-sm" @click="dialog = 'sales'"><i class="fa-solid fa-receipt" aria-hidden="true"></i> Sales</button>
        <button v-if="session && can.sell" type="button" class="btn btn-light btn-sm" @click="askClose">Close register</button>
        <button type="button" class="btn btn-light btn-sm" :aria-pressed="full" @click="full = !full"><i :class="full ? 'fa-solid fa-compress' : 'fa-solid fa-expand'" aria-hidden="true"></i> {{ full ? "Exit full screen" : "Full screen" }}</button>
      </div>
    </header>

    <div v-if="!ready" class="wait"><div class="spinner-border spinner-border-sm" role="status"></div></div>

    <!-- the drawer is counted before the first sale -->
    <form v-else-if="!session" class="start" @submit.prevent="openRegister">
      <i class="fa-solid fa-cash-register" aria-hidden="true"></i>
      <h2>Open the register</h2>
      <template v-if="can.sell">
        <label>Cash in the drawer now<input v-model.number="opening.opening_cash" type="number" min="0" step="any" class="form-control" required /></label>
        <label v-if="outlets.length">Outlet<select v-model="opening.outlet_id" class="form-control"><option :value="null">—</option><option v-for="o in outlets" :key="o.id" :value="o.id">{{ o.title }}</option></select></label>
        <button type="submit" class="btn btn-primary" :disabled="busy">Open register</button>
      </template>
      <p v-else>You may look at the sales, but not sell.</p>
    </form>

    <div v-else class="pos-main">
      <section class="goods" aria-label="Products">
        <div class="find">
          <i class="fa-solid fa-barcode" aria-hidden="true"></i>
          <input ref="finder" v-model="q" type="search" class="form-control" placeholder="Scan a barcode, or type a name or SKU (F2)" aria-label="Find a product" @input="later" @keydown.enter.prevent="scan" />
        </div>
        <div class="cats">
          <button type="button" :class="{ on: !category }" @click="pickCategory(null)">All</button>
          <button v-for="c in mainCategories" :key="c.id" type="button" :class="{ on: category === c.id }" @click="pickCategory(c.id)">{{ c.category_name }}</button>
        </div>
        <div class="grid">
          <button v-for="p in products" :key="p.id" type="button" class="good" :disabled="p.stock !== null && p.stock <= 0" @click="choose(p)">
            <span class="pic"><img v-if="p.image" :src="picture(p.image)" alt="" loading="lazy" /><i v-else class="fa-solid fa-box" aria-hidden="true"></i></span>
            <span class="name">{{ p.name }}</span>
            <span class="price"><b>{{ taka(p.price) }}{{ p.price_to > p.price ? "+" : "" }}</b><s v-if="p.old">{{ taka(p.old) }}</s></span>
            <span v-if="p.stock !== null" class="stock" :class="{ low: p.stock <= 5 }">{{ p.stock > 0 ? `${p.stock} in stock` : "Out of stock" }}</span>
          </button>
        </div>
        <p v-if="!products.length && !searching" class="none">No products found</p>
        <button v-if="more" type="button" class="btn btn-light more" :disabled="searching" @click="load(page + 1)">Show more</button>
      </section>

      <section class="cart" aria-label="Current sale">
        <div class="who">
          <input v-model.trim="cart.phone" type="tel" class="form-control" placeholder="Customer's phone (optional)" aria-label="Customer's phone" maxlength="20" @input="findCustomer" />
          <input v-model.trim="cart.name" type="text" class="form-control" placeholder="Name" aria-label="Customer's name" maxlength="255" />
          <ul v-if="known.length">
            <li v-for="c in known" :key="c.customer_phone"><button type="button" @click="useCustomer(c)">{{ c.customer_name }} · {{ c.customer_phone }}</button></li>
          </ul>
        </div>

        <ul class="lines">
          <li v-for="(l, i) in cart.lines" :key="l.key">
            <div class="what"><b>{{ l.name }}</b><small v-if="words(l.options)">{{ words(l.options) }}</small><small>{{ taka(l.price) }}</small></div>
            <div class="qty">
              <button type="button" aria-label="One less" @click="setQty(i, l.qty - 1)">−</button>
              <input :value="l.qty" type="number" min="1" :aria-label="`Quantity of ${l.name}`" @change="setQty(i, Number($event.target.value))" />
              <button type="button" aria-label="One more" @click="setQty(i, l.qty + 1)">+</button>
            </div>
            <strong>{{ taka(l.price * l.qty) }}</strong>
            <button type="button" class="off" :aria-label="`Remove ${l.name}`" @click="cart.lines.splice(i, 1)"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
          </li>
          <li v-if="!cart.lines.length" class="none">Scan or tap a product to start a sale</li>
        </ul>

        <div class="sum">
          <div><span>Subtotal ({{ pieces }})</span><b>{{ taka(subtotal) }}</b></div>
          <div>
            <label for="pos-disc">Discount</label>
            <span class="two">
              <input id="pos-disc" v-model.number="cart.discount" type="number" min="0" step="any" class="form-control" />
              <select v-model="cart.discount_type" class="form-control" aria-label="Kind of discount"><option value="flat">৳</option><option value="percent">%</option></select>
            </span>
          </div>
          <div><label for="pos-vat">VAT %</label><input id="pos-vat" v-model.number="vat" type="number" min="0" max="100" step="any" class="form-control one" /></div>
          <div class="all"><span>Total</span><b>{{ taka(total) }}</b></div>
        </div>
        <div class="go">
          <button type="button" class="btn btn-light" :disabled="!cart.lines.length" @click="hold">Hold</button>
          <button type="button" class="btn btn-light" :disabled="!cart.lines.length" @click="clear">Clear</button>
          <button type="button" class="btn btn-primary pay" :disabled="!cart.lines.length || !can.sell" @click="dialog = 'pay'">Pay {{ taka(total) }} <kbd>F9</kbd></button>
        </div>
      </section>
    </div>

    <!-- size, colour … -->
    <pos-dialog v-if="picking" :title="picking.name" @close="picking = null">
      <div v-for="o in picking.options" :key="o.name" class="opt">
        <b>{{ o.name }}</b>
        <div>
          <button v-for="v in o.values" :key="v.value" type="button" :class="{ on: picked[o.name] === v.value }" :aria-pressed="picked[o.name] === v.value" :disabled="!sellable(o.name, v.value)" @click="picked[o.name] = picked[o.name] === v.value ? undefined : v.value">
            <span v-if="v.color" class="dot" :style="{ background: v.color }"></span>{{ v.value }}
          </button>
        </div>
      </div>
      <p v-if="picking.variants.length" class="now">{{ variant ? `${taka(variant.price)} · ${variant.stock === null ? "Available" : `${variant.stock} in stock`}` : "Choose the size and colour" }}</p>
      <template #footer><button type="button" class="btn btn-primary" data-first :disabled="picking.variants.length > 0 && !variant" @click="addPicked">Add to sale</button></template>
    </pos-dialog>

    <pos-pay v-if="dialog === 'pay'" :total="total" :methods="methods" :phone="cart.phone" :busy="busy" @close="dialog = ''" @pay="sell" />
    <pos-sales v-if="dialog === 'sales'" :methods="methods" :shop="shop" :can="can" @close="dialog = ''" @changed="refresh" />

    <pos-dialog v-if="dialog === 'held'" title="Sales on hold" @close="dialog = ''">
      <div v-for="(h, i) in held" :key="h.at" class="held">
        <span><b>{{ h.name || h.phone || "Walk-in customer" }}</b><small>{{ clock(h.at) }} · {{ h.lines.length }} products</small></span>
        <button type="button" class="btn btn-light btn-sm" @click="forget(i)">Delete</button>
        <button type="button" class="btn btn-primary btn-sm" @click="resume(i)">Continue</button>
      </div>
    </pos-dialog>

    <pos-dialog v-if="dialog === 'done'" title="Sale complete" @close="next">
      <div class="done">
        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        <p>{{ last.number }}</p>
        <strong v-if="last.due">Due {{ taka(last.due) }}</strong>
        <strong v-else>Change {{ taka(last.change) }}</strong>
        <label><input v-model="autoPrint" type="checkbox" class="form-check-input" /> Print the receipt after every sale</label>
      </div>
      <template #footer>
        <button type="button" class="btn btn-light" @click="print_receipt(last, shop)"><i class="fa-solid fa-print" aria-hidden="true"></i> Print receipt</button>
        <button type="button" class="btn btn-primary" data-first @click="next">New sale</button>
      </template>
    </pos-dialog>

    <pos-dialog v-if="dialog === 'close'" title="Close register" @close="dialog = ''">
      <template v-if="!closed">
        <dl class="count">
          <div><dt>Sales</dt><dd>{{ session.sales }} · {{ taka(session.total) }}</dd></div>
          <div v-for="(amount, method) in session.payments" :key="method"><dt>{{ METHOD[method] || method }}</dt><dd>{{ taka(amount) }}</dd></div>
          <div><dt>Cash at the start</dt><dd>{{ taka(session.opening_cash) }}</dd></div>
          <div class="all"><dt>Cash that should be in the drawer</dt><dd>{{ taka(session.expected_cash) }}</dd></div>
        </dl>
        <label class="lab">Counted cash<input v-model.number="closing.closing_cash" data-first type="number" min="0" step="any" class="form-control" /></label>
        <label class="lab">Note (optional)<input v-model.trim="closing.note" type="text" maxlength="500" class="form-control" /></label>
      </template>
      <div v-else class="done">
        <i class="fa-solid fa-lock" aria-hidden="true"></i>
        <p>The register is closed</p>
        <strong>{{ closed.difference === 0 ? "The cash is right" : closed.difference > 0 ? `${taka(closed.difference)} too much` : `${taka(-closed.difference)} missing` }}</strong>
      </div>
      <template #footer>
        <button type="button" class="btn btn-light" @click="dialog = ''">{{ closed ? "Close" : "Back" }}</button>
        <button v-if="!closed" type="button" class="btn btn-primary" :disabled="busy || closing.closing_cash === ''" @click="closeRegister">Close register</button>
      </template>
    </pos-dialog>
  </div>
</template>

<script setup>
import axios from "axios";
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from "vue";
import { auth_store } from "@/GlobalStore/auth_store";
import PosDialog from "./PosDialog.vue";
import PosPay from "./PosPay.vue";
import PosSales from "./PosSales.vue";
import { METHOD, clock, print_receipt, taka, words } from "./receipt.js";

/** The counter of the shop. Prices, stock and change are checked again on the server (App\Support\PosService). */
const auth = auth_store();
const can = computed(() => ({ sell: auth.has_permission("pos-create"), take_back: auth.has_permission("pos-edit") }));

/* small things kept in this browser */
const keep = (key, first) => {
  let value = first;
  try {
    value = JSON.parse(localStorage.getItem(key)) ?? first;
  } catch {
    /* private mode */
  }
  const box = ref(value);
  watch(box, (now) => { try { localStorage.setItem(key, JSON.stringify(now)); } catch { /* private mode */ } }, { deep: true });
  return box;
};
const held = keep("pos_held", []);
const vat = keep("pos_vat", 0);
const autoPrint = keep("pos_print", false);

const ready = ref(false);
const busy = ref(false);
const full = ref(false);
const dialog = ref("");
const session = ref(null);
const categories = ref([]);
const outlets = ref([]);
const methods = ref([]);
const shop = ref({});

const put = (data) => {
  session.value = data.session;
  categories.value = data.categories;
  outlets.value = data.outlets;
  methods.value = data.methods;
  shop.value = data.shop;
};
const refresh = async () => put((await axios.get("pos", { noCache: true })).data.data);
const fail = (error) => {
  const data = error.response?.data;
  window.s_alert(Object.values(data?.errors || {})[0]?.[0] || data?.message || "Something went wrong. Please try again.", "error");
};

/* register */
const opening = reactive({ opening_cash: 0, outlet_id: null });
const closing = reactive({ closing_cash: "", note: "" });
const closed = ref(null);
async function openRegister() {
  busy.value = true;
  try {
    put((await axios.post("pos/open", opening)).data.data);
    load(1);
    focus();
  } catch (error) {
    fail(error);
  } finally {
    busy.value = false;
  }
}
async function askClose() {
  await refresh();
  closed.value = null;
  Object.assign(closing, { closing_cash: "", note: "" });
  dialog.value = "close";
}
async function closeRegister() {
  busy.value = true;
  try {
    closed.value = (await axios.post("pos/close", closing)).data.data;
    session.value = null;
  } catch (error) {
    fail(error);
  } finally {
    busy.value = false;
  }
}

/* products */
const finder = ref(null);
const q = ref("");
const category = ref(null);
const products = ref([]);
const page = ref(1);
const more = ref(false);
const searching = ref(false);
let wait = null;
let turn = 0;
const mainCategories = computed(() => categories.value.filter((c) => !categories.value.some((p) => p.id === c.parent_category_id)));
const picture = (path) => (/^https?:/.test(path) ? path : `/${path}`);
const focus = () => nextTick(() => finder.value?.focus());

async function load(number = 1) {
  clearTimeout(wait);
  const mine = ++turn;
  searching.value = true;
  try {
    const { items, more: next } = (await axios.get("pos/products", { params: { q: q.value.trim(), category_id: category.value, page: number }, noCache: true })).data.data;
    if (mine !== turn) return [];                 // a newer search is on its way
    products.value = number === 1 ? items : [...products.value, ...items];
    page.value = number;
    more.value = next;
    return items;
  } catch {
    return [];
  } finally {
    if (mine === turn) searching.value = false;
  }
}
const later = () => {
  clearTimeout(wait);
  wait = setTimeout(load, 300);
};
const pickCategory = (id) => {
  category.value = id;
  load();
};
/** Enter, or the scanner's own Enter: an exact SKU or code goes straight into the sale */
async function scan() {
  if (!q.value.trim()) return;
  category.value = null;
  const items = await load();
  const hit = items.find((p) => p.exact) || (items.length === 1 ? items[0] : null);
  if (!hit) return items.length || window.s_alert("No product with this code", "error");
  if (hit.stock !== null && hit.stock <= 0) return window.s_alert("Out of stock", "error");
  const label = hit.variants.find((v) => v.id === hit.scanned);
  if (label) add(hit, label.options, label);
  else choose(hit);
  q.value = "";
  load();
}

/* the sale */
const empty = () => ({ lines: [], phone: "", name: "", discount: 0, discount_type: "flat" });
const cart = reactive(empty());
/** Marks one sale, so sending it twice makes it once (randomUUID is missing on plain http) */
const new_token = () =>
  crypto.randomUUID?.() ?? "10000000-1000-4000-8000-100000000000".replace(/[018]/g, (c) => (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));
let token = new_token();
const picking = ref(null);
const picked = reactive({});
const last = ref({});

const pieces = computed(() => cart.lines.reduce((n, l) => n + l.qty, 0));
const subtotal = computed(() => cart.lines.reduce((n, l) => n + l.price * l.qty, 0));
const discount = computed(() => Math.min(subtotal.value, cart.discount_type === "percent" ? (subtotal.value * Math.min(100, Number(cart.discount) || 0)) / 100 : Number(cart.discount) || 0));
const total = computed(() => {
  const net = subtotal.value - Math.round(discount.value * 100) / 100;
  return Math.round(net + Math.round(net * (Number(vat.value) || 0)) / 100);
});

function choose(product) {
  if (!product.options.length) return add(product, {});
  Object.keys(picked).forEach((name) => delete picked[name]);
  picking.value = product;
}
const chosen = () => Object.fromEntries(Object.entries(picked).filter(([, value]) => value));
const fits = (v, options) => Object.entries(v.options).every(([name, value]) => options[name] === undefined || String(options[name]) === String(value));
/** The combination that is fully chosen */
const variant = computed(() => picking.value?.variants.find((v) => Object.keys(v.options).every((name) => picked[name] !== undefined) && fits(v, picked)) || null);
/** Is there anything left with this value, next to what is already chosen? */
function sellable(name, value) {
  const list = picking.value.variants;
  if (!list.length || !(name in list[0].options)) return true;
  return list.some((v) => (v.stock === null || v.stock > 0) && String(v.options[name]) === String(value) && fits(v, { ...picked, [name]: value }));
}
function addPicked() {
  add(picking.value, chosen(), variant.value);
  picking.value = null;
  focus();
}
function add(product, options, v = null) {
  const key = `${product.id}|${words(options)}`;
  const at = cart.lines.findIndex((l) => l.key === key);
  if (at >= 0) return setQty(at, cart.lines[at].qty + 1);
  const stock = v ? v.stock : product.stock;
  const shelf = v ? `v${v.id}` : product.id;
  if (!room(shelf, stock, 1)) return;
  cart.lines.push({ key, id: product.id, shelf, name: product.name, price: v ? v.price : product.price, stock, options, qty: 1 });
}
/** Lines from the same shelf share its stock: one size and colour, or a product that is not split up */
function room(shelf, stock, extra) {
  const taken = cart.lines.filter((l) => l.shelf === shelf).reduce((n, l) => n + l.qty, 0);
  if (stock === null || taken + extra <= stock) return true;
  window.s_alert(`Only ${stock} in stock`, "error");
  return false;
}
function setQty(i, qty) {
  const line = cart.lines[i];
  if (!(qty >= 1)) return cart.lines.splice(i, 1);
  if (qty > line.qty && !room(line.shelf, line.stock, qty - line.qty)) return;
  line.qty = Math.floor(qty);
}
const reset = () => {
  Object.assign(cart, empty());
  known.value = [];
  token = new_token();
};
async function clear() {
  if (await window.s_confirm("Empty this sale?", "Empty")) reset();
}
function hold() {
  held.value.unshift({ ...JSON.parse(JSON.stringify(cart)), at: new Date().toISOString() });
  reset();
  focus();
}
const forget = (i) => {
  held.value.splice(i, 1);
  if (!held.value.length) dialog.value = "";
};
function resume(i) {
  const [sale] = held.value.splice(i, 1);
  if (cart.lines.length) hold();
  delete sale.at;
  Object.assign(cart, sale);
  dialog.value = "";
}

async function sell(payments) {
  if (busy.value) return;
  busy.value = true;
  try {
    const answer = await axios.post("pos/sales", {
      token, payments, vat_percent: Number(vat.value) || 0, discount: Number(cart.discount) || 0, discount_type: cart.discount_type,
      customer_name: cart.name, customer_phone: cart.phone,
      items: cart.lines.map((l) => ({ product_id: l.id, quantity: l.qty, options: Object.keys(l.options).length ? l.options : null })),
    });
    last.value = answer.data.data;
    dialog.value = "done";
    reset();
    if (autoPrint.value) print_receipt(last.value, shop.value);
    load();
  } catch (error) {
    fail(error);
  } finally {
    busy.value = false;
  }
}
const next = () => {
  dialog.value = "";
  focus();
};

/* who buys */
const known = ref([]);
let asking = null;
function findCustomer() {
  clearTimeout(asking);
  known.value = [];
  if (cart.phone.length < 4) return;
  asking = setTimeout(async () => {
    const phone = cart.phone;
    const found = (await axios.get("pos/customers", { params: { q: phone } })).data.data;
    if (phone === cart.phone) known.value = found.filter((c) => c.customer_phone !== phone || c.customer_name !== cart.name);
  }, 350);
}
const useCustomer = (c) => {
  cart.phone = c.customer_phone;
  cart.name = c.customer_name;
  known.value = [];
};

const onKey = (e) => {
  if (e.key === "F2") {
    e.preventDefault();
    finder.value?.focus();
    finder.value?.select();
  } else if (e.key === "F9" && !dialog.value && !picking.value && session.value && cart.lines.length && can.value.sell) {
    e.preventDefault();
    dialog.value = "pay";
  } else if (e.key === "Escape" && full.value && !dialog.value && !picking.value) full.value = false;
};
onMounted(async () => {
  window.addEventListener("keydown", onKey);
  try {
    await refresh();
    ready.value = true;
    if (session.value) {
      load();
      focus();
    }
  } catch (error) {
    fail(error);
  }
});
onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKey);
  clearTimeout(wait);
  clearTimeout(asking);
});
</script>

<style scoped>
.pos { display: flex; flex-direction: column; gap: 16px; height: calc(100vh - var(--topbar-h) - 2 * var(--content-pad)); min-height: 560px; color: var(--text-primary); }
.pos.full { position: fixed; inset: 0; z-index: 1050; height: 100vh; padding: 14px; background: var(--bg-main); }
.pos-head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 14px; }
h1 { margin: 0; font-size: 1.4rem; font-weight: 700; }
.open { color: var(--text-tertiary); font-size: 0.85rem; }
.acts { display: flex; flex-wrap: wrap; gap: 8px; margin-left: auto; }
.wait { display: grid; flex: 1; place-items: center; }
.start { display: grid; gap: 14px; width: min(380px, 100%); margin: auto; padding: 32px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--surface); text-align: center; }
.start > i { font-size: 38px; color: var(--primary-color); }
.start h2 { margin: 0; font-size: 1.2rem; }
.start label, .lab { display: grid; gap: 6px; margin: 0; text-align: left; font-size: 0.85rem; color: var(--text-secondary); }
.lab { margin-top: 14px; }
.pos-main { display: grid; flex: 1; grid-template-columns: minmax(0, 1fr) minmax(340px, 410px); gap: 16px; min-height: 0; }
.goods, .cart { display: flex; flex-direction: column; min-height: 0; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--surface); }
.goods { padding: 14px; overflow-y: auto; }
.find { position: relative; }
.find i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-tertiary); }
.find input { height: 46px; padding-left: 42px; font-size: 1rem; }
.cats { display: flex; flex: none; gap: 6px; margin: 12px 0; padding-bottom: 4px; overflow-x: auto; }
.cats button { flex: none; padding: 7px 14px; border: 1px solid var(--border-strong); border-radius: 99px; background: none; color: var(--text-secondary); font-size: 0.83rem; }
.cats .on { border-color: var(--primary-color); background: var(--primary-color); color: #fff; }
.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(145px, 1fr)); gap: 10px; }
.good { display: flex; flex-direction: column; gap: 4px; padding: 8px; border: 1px solid var(--border); border-radius: var(--radius); background: var(--surface-elevated); color: var(--text-primary); text-align: left; }
.good:hover:not(:disabled), .good:focus-visible { border-color: var(--primary-color); }
.good:disabled { opacity: 0.45; }
.pic { display: grid; place-items: center; aspect-ratio: 1; margin-bottom: 4px; overflow: hidden; border-radius: 6px; background: var(--bg-hover); color: var(--text-tertiary); font-size: 26px; }
.pic img { width: 100%; height: 100%; object-fit: cover; object-position: center 20%; }
.name { display: -webkit-box; overflow: hidden; -webkit-line-clamp: 2; -webkit-box-orient: vertical; font-size: 0.82rem; line-height: 1.35; }
.price { display: flex; gap: 7px; align-items: baseline; margin-top: auto; }
.price s, .stock { color: var(--text-tertiary); font-size: 0.75rem; }
.stock.low { color: rgb(var(--danger-fg-rgb)); }
.more { align-self: center; margin-top: 14px; }
.none { padding: 30px 10px; text-align: center; color: var(--text-tertiary); font-size: 0.9rem; }
.who { position: relative; display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 14px; border-bottom: 1px solid var(--border); }
.who ul { position: absolute; z-index: 5; top: calc(100% - 8px); left: 14px; right: 14px; margin: 0; padding: 4px; border: 1px solid var(--border); border-radius: var(--radius); background: var(--surface-elevated); box-shadow: var(--shadow-lg); list-style: none; }
.who li button { width: 100%; padding: 9px 10px; border: 0; border-radius: 6px; background: none; color: var(--text-primary); text-align: left; font-size: 0.87rem; }
.who li button:hover { background: var(--bg-hover); }
.lines { flex: 1; margin: 0; padding: 0 14px; overflow-y: auto; list-style: none; }
.lines li:not(.none) { display: grid; grid-template-columns: minmax(0, 1fr) auto 74px 24px; align-items: center; gap: 8px; padding: 11px 0; border-bottom: 1px solid var(--border-soft); }
.what b { display: block; font-size: 0.86rem; font-weight: 500; }
small { display: block; color: var(--text-tertiary); font-size: 0.77rem; }
.lines strong { text-align: right; font-size: 0.9rem; }
.qty { display: flex; border: 1px solid var(--border-strong); border-radius: 7px; overflow: hidden; }
.qty button { width: 30px; height: 32px; border: 0; background: none; color: var(--text-primary); font-size: 1rem; }
.qty button:hover { background: var(--bg-hover); }
.qty input { width: 38px; border: 0; background: none; color: var(--text-primary); text-align: center; -moz-appearance: textfield; }
.qty input::-webkit-inner-spin-button { display: none; }
.off { border: 0; background: none; color: var(--text-tertiary); }
.off:hover { color: rgb(var(--danger-fg-rgb)); }
.sum { display: grid; gap: 8px; padding: 14px; border-top: 1px solid var(--border); font-size: 0.9rem; }
.sum > div { display: flex; align-items: center; justify-content: space-between; }
.sum label { margin: 0; color: var(--text-secondary); }
.sum .form-control { height: 34px; padding: 4px 9px; text-align: right; }
.two { display: grid; grid-template-columns: 84px 66px; gap: 6px; }
.sum .two select { padding-right: 24px; text-align: left; }
.one { width: 156px; }
.sum .all { padding-top: 8px; border-top: 1px dashed var(--border-strong); font-size: 1.25rem; font-weight: 700; }
.go { display: grid; grid-template-columns: auto auto 1fr; gap: 8px; padding: 0 14px 14px; }
.go .btn { min-height: 48px; }
.pay { font-size: 1.05rem; font-weight: 600; }
.pay kbd { margin-left: 6px; opacity: 0.75; font-size: 0.7rem; }
.opt + .opt { margin-top: 16px; }
.opt button:disabled { opacity: 0.35; text-decoration: line-through; }
.now { margin: 18px 0 0; font-weight: 600; }
.opt div { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
.opt button { display: flex; align-items: center; gap: 7px; min-width: 46px; padding: 9px 14px; border: 1px solid var(--border-strong); border-radius: var(--radius); background: none; color: var(--text-primary); }
.opt .on { border-color: var(--primary-color); background: rgb(var(--primary-rgb) / 0.18); font-weight: 600; }
.dot { width: 14px; height: 14px; border: 1px solid var(--border-strong); border-radius: 50%; }
.held { display: flex; align-items: center; gap: 8px; padding: 10px 0; border-bottom: 1px solid var(--border-soft); }
.held span { flex: 1; }
.done { display: grid; justify-items: center; gap: 8px; text-align: center; }
.done > i { font-size: 46px; color: rgb(var(--success-rgb)); }
.done p { margin: 0; color: var(--text-secondary); }
.done strong { font-size: 1.7rem; }
.done label { margin-top: 10px; font-size: 0.85rem; color: var(--text-secondary); }
.count { display: grid; gap: 9px; margin: 0; }
.count div { display: flex; justify-content: space-between; }
.count dt { font-weight: 400; color: var(--text-secondary); }
.count dd { margin: 0; }
.count .all { padding-top: 9px; border-top: 1px dashed var(--border-strong); font-weight: 700; }
@media (max-width: 1099px) {
  .pos { height: auto; }
  .pos.full { overflow-y: auto; }
  .pos-main { grid-template-columns: minmax(0, 1fr); }
  .goods { max-height: 62vh; }
  .grid { grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); }
  .lines { max-height: 40vh; }
  .go { position: sticky; bottom: 0; padding-top: 10px; background: var(--surface); }
}
@media (max-width: 575px) { .who { grid-template-columns: 1fr; } .lines li:not(.none) { grid-template-columns: minmax(0, 1fr) auto 24px; } .lines strong { grid-column: 1; text-align: left; } }
</style>
