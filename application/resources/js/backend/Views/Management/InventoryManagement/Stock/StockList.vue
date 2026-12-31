<template>
  <div class="iv">
    <page-header title="Stock" subtitle="What is in the shop now, per size and colour.">
      <template #actions><button type="button" class="btn btn-light btn-sm" :disabled="!data.items.length" @click="file"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i> Export</button> <router-link v-if="can_buy" class="btn btn-primary btn-sm" :to="{ name: 'AllProductPurchaseOrder' }"><i class="fa-solid fa-truck-ramp-box" aria-hidden="true"></i> Buy goods</router-link></template>
    </page-header>
    <div class="iv-sums">
      <div><small>Pieces in stock</small><strong>{{ data.worth.pieces.toLocaleString("en-IN") }}</strong></div>
      <div><small>You paid for them</small><strong>{{ taka(data.worth.cost) }}</strong></div>
      <div><small>They will sell for</small><strong>{{ taka(data.worth.price) }}</strong></div>
    </div>
    <list-card v-bind="list.bind" :tabs="TABS" placeholder="Name, SKU or barcode" :empty="data.items.length ? '' : 'No products found'" icon="fa-solid fa-boxes-stacked" v-on="list.on">
      <thead><tr><th class="col-index">#</th><th>Product</th><th>SKU</th><th class="num">Stock</th><th class="num">Buying price</th><th class="num">Selling price</th><th class="col-actions"></th></tr></thead>
      <tbody>
        <template v-for="(p, i) in data.items" :key="p.id">
          <tr>
            <td class="col-index">{{ list.no(i) }}</td>
            <td class="text-wrap"><div class="iv-thing"><img v-if="p.image" :src="picture(p.image)" alt="" loading="lazy" /><div><b>{{ p.name }}</b><button v-if="p.variants.length" type="button" class="sizes" :aria-expanded="!!open[p.id]" @click="open[p.id] = !open[p.id]"><i class="fa-solid" :class="open[p.id] ? 'fa-chevron-up' : 'fa-chevron-down'" aria-hidden="true"></i> {{ say(`${p.variants.length} sizes and colours`, `${p.variants.length}টা সাইজ ও রং`) }}<span v-if="short(p)" class="low"> · {{ say(`${short(p)} running low`, `${short(p)}টা শেষ হয়ে আসছে`) }}</span></button></div></div></td>
            <td>{{ p.sku }}</td>
            <td class="num" :class="p.variants.length ? '' : stock_class(p.stock, p.low)">{{ stock_text(p.stock) }}</td>
            <td class="num">{{ p.variants.length || p.cost === null ? "" : taka(p.cost) }}</td>
            <td class="num">{{ taka(p.price) }}<template v-if="p.price_to > p.price"> – {{ taka(p.price_to) }}</template></td>
            <td class="col-actions"><row-menu :items="p.variants.length ? [{ label: open[p.id] ? 'Hide sizes' : 'Show sizes', icon: 'fa-solid fa-list', run: () => (open[p.id] = !open[p.id]) }, past(p)] : [can_edit && fix(p), past(p)]" /></td>
          </tr>
          <template v-if="open[p.id]">
            <tr v-for="v in p.variants" :key="v.id" class="sub">
              <td class="col-index"></td><td>{{ v.name }}</td><td>{{ v.sku }}</td><td class="num" :class="stock_class(v.stock, p.low)">{{ stock_text(v.stock) }}</td><td class="num">{{ v.cost === null ? "" : taka(v.cost) }}</td><td class="num">{{ taka(v.price) }}</td>
              <td class="col-actions"><row-menu :items="[can_edit && fix(p, v), past(p, v)]" /></td>
            </tr>
          </template>
        </template>
      </tbody>
    </list-card>
    <stock-adjust v-if="thing" :thing="thing" @close="thing = null" @saved="saved" />
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from "vue";
import { auth_store } from "@/GlobalStore/auth_store";
import { useList } from "../../../../shared/helpers/use_list.js";
import { download, say } from "../../AccountManagement/Books/books.js";
import StockAdjust from "./StockAdjust.vue";
import { get, picture, stock_class, stock_text, taka, today } from "./inventory.js";
import "./inventory.css";

const auth = auth_store();
const can_edit = computed(() => auth.has_permission("product-stock-edit"));
const can_buy = computed(() => auth.has_permission("product-purchase-order-view"));
const TABS = [{ value: "all", label: "All products" }, { value: "low", label: "Running low" }, { value: "out", label: "Out of stock" }];
const list = useList((p) => get("stock", p), { tab: "all", tabName: "show", data: { worth: { pieces: 0, cost: 0, price: 0 } } });
const data = list.data;
const open = reactive({});
const thing = ref(null);
// what runs out can be one size only, so there the sizes are open
watch(() => data.items, (items) => list.tab !== "all" && items.forEach((p) => (open[p.id] = true)));
const fix = (p, v) => ({ label: "Correct", icon: "fa-regular fa-pen-to-square", run: () => correct(p, v) });
const past = (p, v) => ({ label: "History", icon: "fa-solid fa-clock-rotate-left", to: { name: "StockHistory", query: { product: p.id, ...(v ? { variant: v.id } : {}) } } });
async function file() {
  const rows = await list.everything().catch(() => null);
  const line = (p, v) => [p.name, v?.name || "", (v || p).sku, (v || p).stock, (v || p).cost, (v || p).price];
  rows && download(`stock-${today()}`, [["Product", "Size and colour", "SKU", "Stock", "Buying price", "Selling price"], ...rows.flatMap((p) => (p.variants.length ? p.variants.map((v) => line(p, v)) : [line(p)]))]);
}
const short = (p) => p.variants.filter((v) => v.stock !== null && v.stock <= p.low).length;
const correct = (p, v = null) => (thing.value = { product_id: p.id, variant_id: v?.id ?? null, name: v ? `${p.name} (${v.name})` : p.name, stock: (v ?? p).stock });
const saved = () => {
  thing.value = null;
  list.again();
};
</script>

<style scoped>
.sizes { display: block; margin-top: 2px; padding: 0; border: 0; background: none; color: var(--text-tertiary); font-size: 0.78rem; text-align: left; }
.sizes:hover { color: var(--primary-color); }
.sizes i { margin-right: 4px; font-size: 0.65rem; }
</style>
