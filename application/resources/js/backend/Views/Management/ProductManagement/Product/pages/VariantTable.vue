<template>
  <div>
    <input type="hidden" name="has_variant" :value="on ? 1 : 0" />
    <input v-if="on" id="variants" type="hidden" name="variants" :value="posted" />

    <!-- only the box itself switches: a click on the text next to it does nothing -->
    <div class="vt-switch">
      <input v-model="on" type="checkbox" class="form-check-input" aria-labelledby="vt-title" aria-describedby="vt-help" :disabled="!combos.length" />
      <span><b id="vt-title">Separate stock for every size and colour</b><small id="vt-help">{{ combos.length ? "Each combination gets its own stock, and its own price if you want." : "Choose the sizes and colours above first." }}</small></span>
    </div>

    <template v-if="on && combos.length">
      <p v-if="combos.length > limit" class="text-danger">{{ combos.length }} combinations are too many (at most {{ limit }}). Choose fewer values above.</p>

      <div class="vt-bulk">
        <span>Set for</span>
        <select v-model="bulk.who" class="form-control" aria-label="Which combinations">
          <option value="">All</option>
          <optgroup v-for="b in used" :key="b.name" :label="b.name"><option v-for="v in b.values" :key="v" :value="`${b.name}\n${v}`">{{ b.name }}: {{ v }}</option></optgroup>
        </select>
        <select v-model="bulk.what" class="form-control" aria-label="What to set">
          <option v-for="f in FIELDS" :key="f.key" :value="f.key">{{ f.title }}</option>
          <option v-if="images.length" value="image">Picture</option>
        </select>
        <select v-if="bulk.what === 'image'" v-model="bulk.value" class="form-control" aria-label="Picture"><option value="">None</option><option v-for="(src, i) in images" :key="src" :value="src">Picture {{ i + 1 }}</option></select>
        <input v-else v-model="bulk.value" type="number" min="0" step="any" class="form-control" placeholder="Value" aria-label="Value" @keydown.enter.prevent="applyBulk" />
        <button type="button" class="btn btn-light" @click="applyBulk">Apply</button>
      </div>

      <div class="vt-scroll">
        <table>
          <thead>
            <tr><th>For sale</th><th>Combination</th><th v-if="images.length">Picture</th><th v-for="f in FIELDS" :key="f.key">{{ f.title }}</th><th>Product code (SKU)</th><th>Barcode</th></tr>
          </thead>
          <tbody>
            <tr v-for="row in rows" :key="row.key" :class="{ off: !row.on }">
              <td><input v-model="row.on" type="checkbox" class="form-check-input" :aria-label="`${row.name} for sale`" /></td>
              <td><b>{{ row.name }}</b></td>
              <td v-if="images.length">
                <span class="vt-pic"><img v-if="row.image" :src="src(row.image)" alt="" /><select v-model="row.image" :aria-label="`Picture of ${row.name}`"><option value="">None</option><option v-for="(path, i) in images" :key="path" :value="path">{{ i + 1 }}</option></select></span>
              </td>
              <td v-for="f in FIELDS" :key="f.key"><input v-model="row[f.key]" type="number" min="0" :step="f.step" class="form-control" :placeholder="f.empty" :aria-label="`${f.title} of ${row.name}`" /></td>
              <td><input v-model.trim="row.sku" type="text" maxlength="100" class="form-control wide" placeholder="Automatic" :aria-label="`SKU of ${row.name}`" /></td>
              <td><input v-model.trim="row.code" type="text" maxlength="100" class="form-control wide" :aria-label="`Barcode of ${row.name}`" @keydown.enter.prevent /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <p class="text-muted small mt-2 mb-0">{{ pieces }} pieces in all. An empty price means the price under “Basic”. The buying price is only for your own profit report; customers never see it. An empty stock means: always available, not counted.</p>
    </template>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from "vue";

/** `boxes`: the attributes of the form with the chosen values; `saved`: the combinations the product already has */
const props = defineProps({ boxes: { type: Array, required: true }, saved: { type: Array, default: () => [] }, images: { type: Array, default: () => [] } });
const emit = defineEmits(["update:on"]);

const limit = 300;
const FIELDS = [
  { key: "quantity", title: "Stock", step: 1, empty: "Not counted" },
  { key: "regular_price", title: "Price, if different (৳)", step: "any", empty: "Same" },
  { key: "sales_price", title: "Discount price, if different (৳)", step: "any", empty: "Same" },
  { key: "cost", title: "Buying price (৳)", step: "any", empty: "What you paid" },
];
const on = ref(false);
const src = (path) => (/^https?:|^\//.test(path) ? path : `/${path}`);

const used = computed(() => props.boxes.filter((b) => b.values.length));
/** Every value of the first with every value of the second, and so on */
const combos = computed(() => (used.value.length ? used.value.reduce((all, box) => all.flatMap((c) => box.values.map((v) => ({ ...c, [box.name]: v }))), [{}]) : []));

const id = (options) => JSON.stringify(Object.entries(options).map(([k, v]) => [k, String(v)]).sort((a, b) => (a[0] < b[0] ? -1 : 1)));
const store = reactive({});             // what was typed stays when a value is taken out and put back
const text = (v) => (v === null || v === undefined ? "" : String(v));

watch(
  () => props.saved,
  (saved) => {
    saved.forEach((v) => {
      store[id(v.options)] = { on: v.status === "active", quantity: text(v.quantity), was: text(v.quantity), regular_price: text(v.regular_price), sales_price: text(v.sales_price), cost: text(v.cost), sku: text(v.sku), code: text(v.code), image: v.image || "" };
    });
    if (saved.length) on.value = true;
  },
  { immediate: true }
);
const rows = computed(() =>
  combos.value.slice(0, limit + 1).map((options) => {
    const key = id(options);
    // a combination added later to a product that has others is not for sale until it gets a stock
    store[key] ??= { on: true, quantity: "0", was: null, regular_price: "", sales_price: "", cost: "", sku: "", code: "", image: "" };
    return Object.assign(store[key], { key, options, name: Object.values(options).join(" / ") });
  })
);
const pieces = computed(() => rows.value.reduce((n, r) => n + (r.on ? Number(r.quantity) || 0 : 0), 0));
const posted = computed(() =>
  JSON.stringify(rows.value.map((r) => ({ options: r.options, on: r.on, quantity: r.quantity, quantity_was: r.was, regular_price: r.regular_price, sales_price: r.sales_price, cost: r.cost, sku: r.sku, code: r.code, image: r.image || null })))
);
watch(() => on.value && combos.value.length > 0, (now) => emit("update:on", now), { immediate: true });

/* one value for all, or for one size or colour */
const bulk = reactive({ who: "", what: "quantity", value: "" });
watch(() => bulk.what, () => (bulk.value = ""));
function applyBulk() {
  const [name, value] = bulk.who.split("\n");
  rows.value.filter((r) => !bulk.who || String(r.options[name]) === value).forEach((r) => (r[bulk.what] = String(bulk.value)));
}
</script>

<style scoped>
.vt-switch { display: flex; gap: 12px; align-items: flex-start; margin: 6px 0 16px; padding: 14px; border: 1px solid var(--border-color); border-radius: var(--radius); }
.vt-switch input { flex: none; cursor: pointer; }
.vt-switch b { display: block; font-weight: 600; color: var(--text-primary); }
.vt-switch small { color: var(--text-tertiary); }
.vt-bulk { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 12px; color: var(--text-secondary); font-size: 0.875rem; }
.vt-bulk .form-control { width: 170px; }
.vt-scroll { overflow: auto; max-height: 520px; border: 1px solid var(--border-color); border-radius: var(--radius); }
table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
th { position: sticky; top: 0; z-index: 1; padding: 9px 8px; background: var(--surface-elevated); color: var(--text-tertiary); font-size: 0.75rem; font-weight: 600; text-align: left; white-space: nowrap; }
td { padding: 6px 8px; border-top: 1px solid var(--border-color); color: var(--text-primary); white-space: nowrap; }
td .form-control { width: 104px; height: 34px; padding: 4px 9px; }
td .wide { width: 140px; }
.off b { text-decoration: line-through; opacity: 0.55; }
.vt-pic { display: flex; align-items: center; gap: 6px; }
.vt-pic img { width: 30px; height: 34px; object-fit: cover; border-radius: 4px; }
.vt-pic select { height: 32px; border: 1px solid var(--border-strong); border-radius: 6px; background: var(--input-bg); color: var(--text-primary); }
</style>
