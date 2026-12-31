<template>
  <div class="iv">
    <page-header :title="adding ? 'Generate demo products' : 'Remove demo products'" :subtitle="adding ? 'Made-up products to see how your website looks and to try stock and orders.' : 'Takes away the demo products only. Your own products stay.'" />

    <div v-if="adding" class="card mb-4">
      <form class="card-body" @submit.prevent="make">
        <div class="row">
          <label class="col-md-4 iv-lab"><span>How many</span><select v-model.number="form.count" class="form-control"><option v-for="n in [5, 10, 20, 50]" :key="n" :value="n">{{ n }}</option></select></label>
          <label class="col-md-4 iv-lab"><span>What kind</span><select v-model="form.kind" class="form-control"><option v-for="(title, key) in KIND" :key="key" :value="key">{{ title }}</option></select></label>
          <label class="col-md-4 iv-lab"><span>Category (optional)</span><select v-model="form.category_id" class="form-control"><option value="">No category</option><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.category_name }}</option></select></label>
        </div>
        <p class="text-muted">They appear on your website at once, with "(demo)" after the name. Remove them before you start selling.</p>
        <button type="submit" class="btn btn-primary" :disabled="busy || products.length >= limit">{{ busy ? "Preparing…" : "Generate products" }}</button>
      </form>
    </div>
    <div v-else class="card mb-4">
      <div class="card-body">
        <p class="text-muted">A demo product that is in an order goes to the trash, so the old order stays complete. The others are deleted for good.</p>
        <p class="text-muted">Did you turn one of them into a real product? Open it and set "Demo product" to No. Then it stays.</p>
        <button type="button" class="btn btn-danger" :disabled="busy || !products.length" @click="remove">{{ busy ? "Preparing…" : "Remove all demo products" }}</button>
      </div>
    </div>

    <list-card>
        <thead><tr><th>Demo products now</th><th>SKU</th><th class="num">Stock</th></tr></thead>
        <tbody>
          <tr v-for="p in products" :key="p.id">
            <td><div class="iv-thing"><img v-if="p.image" :src="`/${p.image}`" alt="" /><b>{{ p.name }}</b></div></td><td>{{ p.sku }}</td><td class="num">{{ p.stock }}</td>
          </tr>
          <tr v-if="!products.length"><td colspan="3" class="none">{{ loading ? "Loading…" : "There are no demo products" }}</td></tr>
        </tbody>
      </list-card>
  </div>
</template>

<script setup>
import axios from "axios";
import { computed, reactive, ref } from "vue";
import { useRoute } from "vue-router";
import "../InventoryManagement/Stock/inventory.css";

const KIND = { mixed: "A bit of everything", clothes: "Clothes, shoes and bags", gadgets: "Gadgets", home: "Food and home" };
const route = useRoute();
const adding = computed(() => route.name === "DemoProductsMake");
const form = reactive({ count: 10, kind: "mixed", category_id: "" });
const products = ref([]);
const limit = ref(100);
const categories = ref([]);
const loading = ref(true);
const busy = ref(false);

async function load() {
  const { data } = await axios.get("saas/demo-products", { noCache: true });
  products.value = data.data.products;
  limit.value = data.data.limit;
  loading.value = false;
}
load();
axios.get("product-categories", { params: { get_all: 1, status: "active", limit: 1000 } }).then(({ data }) => (categories.value = Array.isArray(data.data) ? data.data : data.data?.data || [])).catch(() => {});

async function run(path, body, done) {
  busy.value = true;
  try {
    const { data } = await axios.post(path, body);
    window.s_alert(done(data.data));
    await load();
  } catch (error) {
    window.s_alert(error.response?.data?.message || "Something went wrong. Please try again.", "error");
  } finally {
    busy.value = false;
  }
}
const make = () => run("saas/demo-products", { ...form, category_id: form.category_id || null }, ({ made }) => (made ? "Demo products are ready" : "You already have as many demo products as possible"));
async function remove() {
  if (await window.s_confirm("Remove all demo products?", "Yes, remove them")) run("saas/demo-products/remove", {}, () => "Demo products are removed");
}
</script>
