<template>
  <div class="iv">
    <page-header title="Sales and profit" subtitle="Website and counter together. Cancelled and returned orders do not count." />
    <template v-if="data">
      <div class="iv-sums">
        <div><small>Orders</small><strong>{{ data.orders }}</strong><small>{{ say(`${data.pieces} pieces`, `${data.pieces} পিস`) }}</small></div>
        <div><small>Goods sold for</small><strong>{{ taka(data.sales) }}</strong><small v-if="data.discount">{{ say(`less ${taka(data.discount)} discount`, `ছাড় ${taka(data.discount)} বাদ যাবে`) }}</small></div>
        <div v-if="data.returned"><small>Given back to customers</small><strong>{{ taka(data.returned) }}</strong></div>
        <div><small>You had paid for them</small><strong>{{ taka(data.cost) }}</strong></div>
        <div class="good"><small>Profit</small><strong>{{ taka(data.profit) }}</strong><small>before rent, ads and other costs</small></div>
        <div><small>Value of the stock</small><strong>{{ taka(data.worth.cost) }}</strong><small>{{ say(`${data.worth.pieces} pieces`, `${data.worth.pieces} পিস`) }}</small></div>
      </div>
      <p v-if="data.unknown" class="low">{{ say(`Goods for ${taka(data.unknown)} were sold without a buying price and are left out of the profit. Fill in the buying price of the products.`, `${taka(data.unknown)} টাকার মাল কেনা দাম ছাড়া বিক্রি হয়েছে, তাই লাভে ধরা হয়নি। পণ্যের কেনা দাম লিখুন।`) }}</p>
    </template>
    <list-card :loading="!data" :empty="data?.top.length ? '' : 'Nothing sold in these days'" icon="fa-solid fa-chart-line">
      <template #toolbar>
        <div class="segmented"><button v-for="[title, back] in [['Today', 0], ['7 days', 6], ['30 days', 29]]" :key="title" type="button" class="segmented-item" :class="{ 'is-active': from === today(back) && to === today() }" @click="range(back)">{{ title }}</button></div>
        <div class="crud-toolbar-actions"><input v-model="from" type="date" class="form-control" aria-label="From" @change="load" /><input v-model="to" type="date" class="form-control" aria-label="To" @change="load" /></div>
      </template>
          <thead><tr><th>Best sellers</th><th>Size and colour</th><th class="num">Pieces</th><th class="num">Sales</th><th class="num">Profit</th></tr></thead>
          <tbody v-if="data">
            <tr v-for="(t, i) in data.top" :key="i"><td><b>{{ t.name }}</b></td><td>{{ t.variant || "—" }}</td><td class="num">{{ t.pieces }}</td><td class="num">{{ taka(t.sales) }}</td><td class="num">{{ t.profit === null ? "No buying price" : taka(t.profit) }}</td></tr>
          </tbody>
    </list-card>
  </div>
</template>

<script setup>
import { ref } from "vue";
import { say } from "../../AccountManagement/Books/books.js";
import { get, taka, today } from "./inventory.js";
import "./inventory.css";

const from = ref(today(29));
const to = ref(today());
const data = ref(null);
const load = async () => from.value <= to.value && (data.value = await get("report", { from: from.value, to: to.value }));
const range = (back) => {
  from.value = today(back);
  to.value = today();
  load();
};
load();
</script>
