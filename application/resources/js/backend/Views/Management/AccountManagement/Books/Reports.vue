<template>
  <div class="iv bk bk-print" translate="no">
    <report-head :title="title" :period="period" :ready="!!data" @file="file" />
    <list-card :loading="busy" :empty="data ? '' : say('Nothing here yet', 'এখনো কিছু নেই')">
      <template #toolbar><period-bar :from="from" :to="to" :single="single" @pick="(a, b) => { from = a; to = b; load(); }" /></template>
      <template v-if="data && report === 'trial'">
        <thead><tr><th>{{ say("Code", "কোড") }}</th><th>{{ say("Account", "অ্যাকাউন্ট") }}</th><th>{{ say("Type", "ধরন") }}</th><th class="num">{{ say("Debit", "ডেবিট") }}</th><th class="num">{{ say("Credit", "ক্রেডিট") }}</th></tr></thead>
        <tbody>
          <tr v-for="r in data.rows" :key="r.id"><td>{{ r.code }}</td><td><button type="button" class="name" @click="ledger(r)">{{ nm(r.name) }}</button></td><td>{{ say(...TYPES[r.type]) }}</td><td class="num">{{ r.debit ? tk(r.debit) : "" }}</td><td class="num">{{ r.credit ? tk(r.credit) : "" }}</td></tr>
          <tr v-if="!data.rows.length"><td colspan="5" class="none">{{ say("Nothing here yet", "এখনো কিছু নেই") }}</td></tr>
          <tr class="sum big"><td colspan="3">{{ say("Total", "মোট") }}</td><td class="num">{{ tk(data.debit) }}</td><td class="num">{{ tk(data.credit) }}</td></tr>
        </tbody>
      </template>
      <template v-else-if="data && report === 'expense'">
        <thead><tr><th>{{ say("Expense", "খরচের খাত") }}</th><th class="num">{{ say("Share", "শতকরা") }}</th><th class="num">{{ say("Amount", "টাকা") }}</th></tr></thead>
        <tbody>
          <tr v-for="r in costs" :key="r.id"><td><button type="button" class="name" @click="ledger(r)">{{ nm(r.name) }}</button></td><td class="num">{{ data.costs_total > 0 ? `${Math.round((r.amount / data.costs_total) * 1000) / 10}%` : "" }}</td><td class="num">{{ tk(r.amount) }}</td></tr>
          <tr v-if="!costs.length"><td colspan="3" class="none">{{ say("No expenses in these days", "এই দিনগুলোতে কোনো খরচ নেই") }}</td></tr>
          <tr class="sum big"><td colspan="2">{{ say("Total expenses", "মোট খরচ") }}</td><td class="num">{{ tk(data.costs_total) }}</td></tr>
        </tbody>
      </template>
      <!-- profit and loss, balance sheet, cash flow: titles, lines and sums under each other -->
      <template v-else-if="data">
        <tbody>
          <tr v-for="(r, i) in lines" :key="i" :class="{ head: r.head, sum: r.sum, big: r.big }">
            <td :colspan="r.head ? 2 : 1"><button v-if="r.id" type="button" class="name" @click="ledger(r)">{{ r.name }}</button><template v-else>{{ r.name }}</template></td>
            <td v-if="!r.head" class="num" :class="r.big && report === 'profit' ? (r.amount < 0 ? 'out' : 'plus') : ''">{{ tk(r.amount) }}</td>
          </tr>
        </tbody>
      </template>
    </list-card>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { useRouter } from "vue-router";
import PeriodBar from "./PeriodBar.vue";
import ReportHead from "./ReportHead.vue";
import { TYPES, day, download, get, kind, month, nm, now, say, tk } from "./books.js";

const props = defineProps({ report: { type: String, required: true } });
const router = useRouter();
const single = ["balance", "trial"].includes(props.report);
const [from, to, data, busy] = [ref(month(0)[0]), ref(now()), ref(null), ref(true)];
const title = computed(() => ({ profit: say("Profit & loss", "লাভ-ক্ষতি"), balance: say("Balance sheet", "ব্যালেন্স শিট"), trial: say("Trial balance", "ট্রায়াল ব্যালেন্স"), cashflow: say("Cash flow", "ক্যাশ ফ্লো"), expense: say("Expense report", "খরচের রিপোর্ট") })[props.report]);
const period = computed(() => (single ? say(`As at ${day(to.value)}`, `${day(to.value)} পর্যন্ত`) : `${day(from.value)} – ${day(to.value)}`));

let turn = 0;
async function load() {
  if (!single && from.value > to.value) return;
  const mine = ++turn;
  busy.value = true;
  const answer = await get(`reports/${props.report === "expense" ? "profit" : props.report}`, { from: single ? "" : from.value, to: to.value }).catch(() => null);
  if (mine === turn) [data.value, busy.value] = [answer, false];
}
load();
const ledger = (row) => router.push({ name: "BooksLedger", query: { account: row.id, ...(single ? {} : { from: from.value }), to: to.value } });

const costs = computed(() => [...data.value.costs].sort((a, b) => b.amount - a.amount));
const rows = (list, sign = 1) => list.map((r) => ({ id: r.id, name: r.kind ? kind(r.kind) : nm(r.name), amount: sign * r.amount }));
const head = (name) => ({ name, head: true });
const total = (name, amount, big = false) => ({ name, amount, sum: true, big });
const lines = computed(() => {
  const d = data.value;
  if (props.report === "profit") {
    return [head(say("Revenue", "আয়")), ...rows(d.sales), total(say("Net sales", "নিট বিক্রি"), d.net_sales), head(say("Cost of goods sold", "বিক্রি হওয়া মালের খরচ")), ...rows(d.goods, -1), total(say("Gross profit", "মোট লাভ (খরচের আগে)"), d.gross),
      head(say("Operating expenses", "দোকানের খরচ")), ...rows(d.costs, -1), total(say("Total expenses", "মোট খরচ"), -d.costs_total), ...(d.other.length ? [head(say("Other income", "অন্যান্য আয়")), ...rows(d.other)] : []), total(d.profit < 0 ? say("Net loss", "নিট ক্ষতি") : say("Net profit", "নিট লাভ"), d.profit, true)];
  }
  if (props.report === "balance") {
    return [head(say("Assets", "সম্পদ")), ...rows(d.have), total(say("Total assets", "মোট সম্পদ"), d.have_total, true), head(say("Liabilities", "দায়")), ...rows(d.owe), total(say("Total liabilities", "মোট দায়"), d.owe_total),
      head(say("Owner's equity", "মালিকানা")), ...rows(d.own), { name: say("Profit so far", "এ পর্যন্ত লাভ"), amount: d.profit }, total(say("Total equity", "মোট মালিকানা"), d.own_total), total(say("Total liabilities and equity", "মোট দায় ও মালিকানা"), d.owe_total + d.own_total, true)];
  }
  const part = (name, list) => (list.length ? [head(name), ...rows(list), total(say("Net", "নিট"), list.reduce((n, r) => n + r.amount, 0))] : []);
  return [total(say("Money at the start", "শুরুতে টাকা"), d.before), ...part(say("From running the shop", "দোকান চালানো থেকে"), d.operating), ...part(say("Investing", "সম্পদ কেনা"), d.investing), ...part(say("Financing (owner and loans)", "মালিক ও ধার-লোন"), d.financing), total(say("Change in these days", "এই কয়দিনে পরিবর্তন"), d.change), total(say("Money at the end", "শেষে টাকা"), d.after, true)];
});

function file() {
  const d = data.value;
  const table = { trial: () => [[say("Code", "কোড"), say("Account", "অ্যাকাউন্ট"), say("Debit", "ডেবিট"), say("Credit", "ক্রেডিট")], ...d.rows.map((r) => [r.code, nm(r.name), r.debit || "", r.credit || ""]), ["", say("Total", "মোট"), d.debit, d.credit]], expense: () => [...costs.value.map((r) => [nm(r.name), r.amount]), [say("Total expenses", "মোট খরচ"), d.costs_total]] }[props.report];
  download(`${props.report}-${to.value}`, [[title.value, period.value], ...(table ? table() : lines.value.map((r) => (r.head ? [r.name] : [r.name, r.amount])))]);
}
</script>

<style scoped>
.big td { font-size: 1.05rem; }
</style>
