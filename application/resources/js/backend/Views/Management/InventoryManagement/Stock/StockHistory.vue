<template>
  <div class="iv">
    <page-header title="Stock history" subtitle="Every change of the stock: when, why and by whom."><template #actions><button type="button" class="btn btn-light btn-sm" :disabled="!data.items.length" @click="file"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i> Export</button></template></page-header>
    <list-card v-bind="list.bind" placeholder="Product name or SKU" :empty="data.items.length ? '' : 'Nothing here yet'" icon="fa-solid fa-clock-rotate-left" v-on="list.on">
      <template v-if="one.product_id" #toolbar><button type="button" class="btn btn-light" @click="all"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Show all products</button></template>
      <template #filters>
        <label class="form-group">Reason<select v-model="list.f.reason" class="form-select"><option value="">Every reason</option><option v-for="(title, key) in REASON" :key="key" :value="key">{{ title }}</option></select></label>
        <div class="filter-grid"><label class="form-group">From<input v-model="list.f.from" type="date" class="form-control" /></label><label class="form-group">To<input v-model="list.f.to" type="date" class="form-control" /></label></div>
      </template>
      <thead><tr><th class="col-index">#</th><th>Time</th><th>Product</th><th>Reason</th><th class="num">Change</th><th class="num">Left</th><th>By</th></tr></thead>
      <tbody>
        <tr v-for="(m, i) in data.items" :key="m.id">
          <td class="col-index">{{ list.no(i) }}</td>
          <td>{{ clock(m.time) }}</td>
          <td class="text-wrap"><b>{{ m.product }}</b><small v-if="m.variant">{{ m.variant }}</small></td>
          <td class="text-wrap">{{ REASON[m.reason] || m.reason }}<small v-if="note(m)">{{ note(m) }}</small></td>
          <td class="num" :class="m.change > 0 ? 'plus' : 'out'">{{ m.change > 0 ? "+" : "" }}{{ m.change }}</td>
          <td class="num">{{ m.balance }}</td>
          <td>{{ m.by || "Website" }}</td>
        </tr>
      </tbody>
    </list-card>
  </div>
</template>

<script setup>
import { reactive } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useList } from "../../../../shared/helpers/use_list.js";
import { download, say } from "../../AccountManagement/Books/books.js";
import { REASON, clock, get, taka, today } from "./inventory.js";
import "./inventory.css";

const route = useRoute();
const router = useRouter();
const one = reactive({ product_id: route.query.product || "", variant_id: route.query.variant || "" });
const list = useList((p) => get("movements", { ...one, ...p }), { filters: { reason: "", from: "", to: "" } });
const data = list.data;
const note = (m) => [m.order, m.purchase && say(`Purchase no. ${m.purchase}`, `কেনা নং ${m.purchase}`), m.cost && say(`bought for ${taka(m.cost)}`, `কেনা দাম ${taka(m.cost)}`), m.note].filter(Boolean).join(" · ");
function all() {
  one.product_id = one.variant_id = "";
  router.replace({ name: "StockHistory" });
  list.load();
}
async function file() {
  const rows = await list.everything().catch(() => null);
  rows && download(`stock-history-${today()}`, [["Time", "Product", "Size and colour", "Reason", "Note", "Change", "Left", "By"], ...rows.map((m) => [clock(m.time), m.product, m.variant, REASON[m.reason] || m.reason, note(m), m.change, m.balance, m.by || "Website"])]);
}
</script>
