<template>
  <div class="iv">
    <page-header title="Purchases" subtitle="Goods you buy. Press “Received” when they arrive: the stock goes up by itself.">
      <template #actions><button type="button" class="btn btn-light btn-sm" :disabled="!data.items.length" @click="file"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i> Export</button> <button v-if="can.create" type="button" class="btn btn-primary btn-sm" @click="start()"><i class="fa-solid fa-plus" aria-hidden="true"></i> New purchase</button></template>
    </page-header>
    <list-card v-bind="list.bind" :tabs="TABS" placeholder="Number, supplier or invoice" :empty="data.items.length ? '' : 'No purchases yet'" icon="fa-solid fa-truck-ramp-box" v-on="list.on">
      <thead><tr><th class="col-index">#</th><th>Number</th><th>Supplier</th><th class="num">Pieces</th><th class="num">Total</th><th>Status</th><th class="col-actions"></th></tr></thead>
      <tbody>
        <tr v-for="(p, i) in data.items" :key="p.id">
          <td class="col-index">{{ list.no(i) }}</td>
          <td><button type="button" class="number" @click="edit(p)">{{ p.code || `#${p.id}` }}</button><small>{{ p.date }}</small></td><td>{{ p.supplier || "—" }}<small>{{ p.reference }}</small></td><td class="num">{{ p.pieces }}</td>
          <td class="num">{{ taka(p.total) }}<small v-if="p.state !== 'cancelled'">{{ p.left > 0 ? "Not paid yet:" : "Paid" }} <template v-if="p.left > 0">{{ taka(p.left) }}</template></small></td>
          <td><span class="status-badge" :class="TONE[p.state]">{{ STATE[p.state] }}</span><button v-if="p.state === 'pending' && can.edit" type="button" class="btn btn-primary btn-sm ms-2" @click="receive(p)">Received</button></td>
          <td class="col-actions"><row-menu :items="[{ label: p.state === 'pending' && can.edit ? 'Edit' : 'View', icon: p.state === 'pending' && can.edit ? 'fa-regular fa-pen-to-square' : 'fa-regular fa-eye', run: () => edit(p) }]" /></td>
        </tr>
      </tbody>
    </list-card>

    <pos-dialog v-if="form" :title="form.code || 'New purchase'" wide @close="form = null">
      <fieldset :disabled="locked" class="pu">
        <div class="pu-top">
          <label class="iv-lab">Supplier
            <span class="pu-two"><select v-model="form.supplier_id" class="form-control"><option :value="null">—</option><option v-for="s in data.suppliers" :key="s.id" :value="s.id">{{ s.name }}</option></select><button v-if="!locked && can.supplier" type="button" class="btn btn-light" @click="adding = !adding">New</button></span>
          </label>
          <label class="iv-lab"><span class="req-text">Date</span><input v-model="form.date" type="date" class="form-control" required /></label>
          <label class="iv-lab">Supplier's invoice no.<input v-model.trim="form.reference" type="text" maxlength="255" class="form-control" /></label>
        </div>
        <div v-if="adding" class="iv-bar"><input v-model.trim="supplier.name" class="form-control grow" placeholder="Name of the new supplier" aria-label="Name of the new supplier" @keydown.enter.prevent="addSupplier" /><input v-model.trim="supplier.phone" class="form-control" placeholder="Phone" aria-label="Phone" /><button type="button" class="btn btn-primary" :disabled="!supplier.name" @click="addSupplier">Add</button></div>

        <div v-if="!locked" class="pu-find">
          <input ref="finder" v-model="find" type="search" class="form-control" placeholder="Scan a barcode, or type a product name or SKU" aria-label="Add a product" @input="later" @keydown.enter.prevent="search(true)" />
          <ul v-if="found.length">
            <li v-for="p in found" :key="p.id">
              <div class="iv-thing"><img v-if="p.image" :src="picture(p.image)" alt="" /><b>{{ p.name }}</b><button v-if="!p.variants.length" type="button" class="btn btn-light btn-sm" @click="add(p)">Add</button><button v-else type="button" class="btn btn-light btn-sm" @click="p.variants.forEach((v) => add(p, v, 0))">Add all sizes</button></div>
              <div v-if="p.variants.length" class="pu-sizes"><button v-for="v in p.variants" :key="v.id" type="button" @click="add(p, v)">{{ v.name }} <small>{{ stock_text(v.stock) }}</small></button></div>
            </li>
          </ul>
          <p v-else-if="searched && find" class="text-muted small mt-2 mb-0">No products found</p>
        </div>

        <list-card class="mb-3">
          <thead><tr><th>Product</th><th>Pieces</th><th>Buying price per piece (৳)</th><th class="num">Total</th><th></th></tr></thead>
          <tbody>
            <tr v-for="(l, i) in form.lines" :key="`${l.product_id}-${l.variant_id}`">
              <td>{{ l.name }}<small v-if="l.price">Sells for {{ taka(l.price) }}</small></td><td><input v-model.number="l.quantity" type="number" min="0" step="1" class="form-control" :aria-label="`Pieces of ${l.name}`" /></td><td><input v-model.number="l.cost" type="number" min="0" step="any" class="form-control" :class="{ blank: l.quantity > 0 && !(l.cost > 0) }" placeholder="What you paid" :aria-label="`Buying price of ${l.name}`" /></td>
              <td class="num">{{ taka((l.quantity || 0) * (l.cost || 0)) }}</td><td class="acts"><button v-if="!locked" type="button" class="btn btn-light btn-sm" :aria-label="`Remove ${l.name}`" @click="form.lines.splice(i, 1)"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></td>
            </tr>
            <tr v-if="!form.lines.length"><td colspan="5" class="none">Add the products you bought</td></tr>
          </tbody>
        </list-card>
        <p v-if="!locked && unpriced" class="low mb-0">{{ unpriced }} {{ unpriced === 1 ? "product has" : "products have" }} no buying price yet. Without it the profit cannot be worked out.</p>
        <div class="pu-top mt-3">
          <label class="iv-lab">Discount (৳)<input v-model.number="form.discount" type="number" min="0" step="any" class="form-control" /></label>
          <label class="iv-lab">Transport and other costs (৳)<input v-model.number="form.extra" type="number" min="0" step="any" class="form-control" /></label>
          <label class="iv-lab">Note<input v-model.trim="form.note" type="text" maxlength="1000" class="form-control" /></label>
        </div>
        <div class="pu-top">
          <label class="iv-lab">Paid now (৳)<span class="pu-two"><input v-model.number="form.paid_amount" type="number" min="0" :max="total" step="any" class="form-control" placeholder="0" /><button v-if="!locked" type="button" class="btn btn-light" @click="form.paid_amount = total">Pay all</button></span></label>
          <label class="iv-lab">Paid from<select v-model="form.paid_from" class="form-control"><option v-for="(title, key) in PLACES" :key="key" :value="key">{{ title }}</option></select></label>
        </div>
        <div class="pu-sum"><span v-if="total - (form.paid_amount || 0) > 0">Still to pay <b>{{ taka(total - (form.paid_amount || 0)) }}</b></span><span class="ms-auto">Total <strong>{{ taka(total) }}</strong></span></div>
      </fieldset>
      <template #footer>
        <button v-if="form.id && !locked" type="button" class="btn btn-light" :disabled="busy" @click="cancel">Cancel this purchase</button>
        <button v-if="!locked" type="button" class="btn btn-light" :disabled="busy || !ready" @click="save()">Save, not here yet</button>
        <button v-if="!locked && can.edit" type="button" class="btn btn-primary" :disabled="busy || !ready" @click="save(true)">Save and received</button>
        <button v-if="locked" type="button" class="btn btn-light" @click="form = null">Close</button>
      </template>
    </pos-dialog>
  </div>
</template>

<script setup>
import axios from "axios";
import { computed, nextTick, onBeforeUnmount, reactive, ref } from "vue";
import { auth_store } from "@/GlobalStore/auth_store";
import { useList } from "../../../../shared/helpers/use_list.js";
import { download } from "../../AccountManagement/Books/books.js";
import PosDialog from "../../Pos/PosDialog.vue";
import { get, picture, send, stock_text, taka, today } from "./inventory.js";
import "./inventory.css";

const TONE = { pending: "is-warning", received: "is-success", cancelled: "" };
const STATE = { pending: "On the way", received: "Received", cancelled: "Cancelled" };
const PLACES = { cash: "Cash in hand", bkash: "bKash", nagad: "Nagad", rocket: "Rocket", bank: "Bank" };
const auth = auth_store();
const can = computed(() => ({ create: auth.has_permission("product-purchase-order-create"), edit: auth.has_permission("product-purchase-order-edit"), supplier: auth.has_permission("product-supplier-create") }));
const TABS = [{ value: "", label: "All" }, ...Object.entries(STATE).map(([value, label]) => ({ value, label }))];
const list = useList((p) => get("purchases", p), { tabName: "state", data: { suppliers: [] } });
const data = list.data;
const busy = ref(false);
async function file() {
  const rows = await list.everything().catch(() => null);
  rows && download(`purchases-${today()}`, [["Number", "Date", "Supplier", "Supplier's invoice no.", "Pieces", "Total", "Not paid yet", "State"], ...rows.map((p) => [p.code || p.id, p.date, p.supplier, p.reference, p.pieces, p.total, p.left, STATE[p.state]])]);
}

/* the form */
const form = ref(null);
const locked = computed(() => Boolean(form.value?.id) && (form.value.state !== "pending" || !can.value.edit));
const total = computed(() => Math.max(0, form.value.lines.reduce((n, l) => n + (l.quantity || 0) * (l.cost || 0), 0) - (form.value.discount || 0)) + (form.value.extra || 0));
const unpriced = computed(() => form.value.lines.filter((l) => l.quantity > 0 && !(l.cost > 0)).length);
const ready = computed(() => form.value.date && form.value.lines.some((l) => l.quantity > 0));
const finder = ref(null);
function start(purchase = null) {
  form.value = purchase ?? { id: null, supplier_id: null, date: today(), reference: "", note: "", paid_amount: "", paid_from: "cash", discount: 0, extra: 0, lines: [] };
  Object.assign(find, { value: "" });
  found.value = [];
  adding.value = false;
  nextTick(() => finder.value?.focus());
}
const edit = async (p) => start(await get(`purchases/${p.id}`));

async function run(job) {
  if (busy.value) return;
  busy.value = true;
  try {
    await job();
    await list.again();
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
const save = async (received = false) => {
  if (received && unpriced.value && !(await window.s_confirm("Some products have no buying price. Were they really free?", "Yes, they were free"))) return;
  return run(async () => {
    const f = form.value;
    const saved = await send(f.id ? `purchases/${f.id}` : "purchases", { ...f, paid_amount: f.paid_amount || 0, discount: f.discount || 0, extra: f.extra || 0, lines: f.lines.filter((l) => l.quantity > 0).map((l) => ({ ...l, cost: l.cost || 0 })) });
    form.value = saved;                                  // if receiving fails, the next try changes this one
    if (received) await send(`purchases/${saved.id}/receive`);
    window.s_alert(received ? "The stock has been updated" : "Saved");
    form.value = null;
  });
};
const receive = async (p) => (await window.s_confirm(`Are all ${p.pieces} pieces here? They are added to the stock.`, "Received")) && run(async () => { await send(`purchases/${p.id}/receive`); window.s_alert("The stock has been updated"); });
const cancel = async () => (await window.s_confirm("Cancel this purchase?", "Cancel it")) && run(async () => { await send(`purchases/${form.value.id}/cancel`); form.value = null; });

/* products */
const find = ref("");
const found = ref([]);
const searched = ref(false);
let wait = null;
let turn = 0;
const later = () => {
  clearTimeout(wait);
  searched.value = false;
  wait = setTimeout(search, 300);
};
async function search(entered = false) {
  clearTimeout(wait);
  const text = find.value.trim();
  if (!text) return (found.value = []);
  const mine = ++turn;
  const items = await get("purchases/items", { q: text });
  if (mine !== turn) return;
  searched.value = true;
  found.value = items;
  // Enter, or the scanner's own Enter: an exact code goes straight into the list
  const hit = entered === true && items.find((p) => p.exact);
  const size = hit && hit.variants.find((v) => v.exact);
  if (hit && (size || !hit.variants.length)) {
    add(hit, size || null);
    find.value = "";
    found.value = [];
  }
}
function add(p, v = null, quantity = 1) {
  const line = form.value.lines.find((l) => l.product_id === p.id && (l.variant_id ?? null) === (v?.id ?? null));
  if (line) return (line.quantity = (line.quantity || 0) + quantity);
  form.value.lines.push({ product_id: p.id, variant_id: v?.id ?? null, name: v ? `${p.name} (${v.name})` : p.name, quantity, cost: Number(v?.cost ?? p.cost) || "", price: v?.price ?? p.price });
}
onBeforeUnmount(() => clearTimeout(wait));

/* supplier */
const adding = ref(false);
const supplier = reactive({ name: "", phone: "" });
async function addSupplier() {
  if (!supplier.name) return;
  const made = (await axios.post("product-suppliers/store", { ...supplier, status: "active" })).data.data;
  data.suppliers.push({ id: made.id, name: made.name });
  form.value.supplier_id = made.id;
  Object.assign(supplier, { name: "", phone: "" });
  adding.value = false;
}
</script>

<style scoped>
.pu { margin: 0; padding: 0; border: 0; min-width: 0; }
.pu-top { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0 14px; }
.pu-two { display: flex; gap: 8px; }
.pu-find { position: relative; margin-bottom: 14px; }
.pu-find ul { max-height: 300px; margin: 8px 0 0; padding: 0; overflow: auto; border: 1px solid var(--border); border-radius: var(--radius); list-style: none; }
.pu-find li { padding: 10px 12px; }
.pu-find li + li { border-top: 1px solid var(--border); }
.pu-find .iv-thing b { flex: 1; font-size: 0.9rem; }
.pu-sizes { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 9px; }
.pu-sizes button { display: flex; gap: 7px; align-items: baseline; padding: 6px 11px; border: 1px solid var(--border-strong); border-radius: var(--radius); background: none; color: var(--text-primary); font-size: 0.83rem; }
.pu-sizes button:hover { border-color: var(--primary-color); }
.pu td .form-control { width: 140px; height: 34px; }
.pu td, .pu th { padding-inline: 8px; }
.number { padding: 0; border: 0; background: none; color: inherit; font-weight: 600; text-decoration: underline; text-decoration-color: var(--border-strong); text-underline-offset: 3px; }
.pu .blank { border-color: rgb(var(--warning-rgb)); }
.pu-sum { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; align-items: center; color: var(--text-secondary); }
.pu-sum strong { margin-left: 10px; font-size: 1.4rem; color: var(--text-primary); }
</style>
