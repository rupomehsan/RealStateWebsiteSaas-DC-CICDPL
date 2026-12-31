<template>
  <div class="iv bk bk-print" translate="no">
    <report-head :title="title" :period="period" :ready="!!data" @file="file" />
    <not-open v-if="closed" />
    <template v-else>
      <p v-if="loaded && !choice.length" class="box">{{ say("There is no account of this kind yet. Add one in the chart of accounts.", "এ ধরনের কোনো অ্যাকাউন্ট নেই। চার্ট অব অ্যাকাউন্টসে যোগ করুন।") }}</p>
      <template v-else>
        <div v-if="data" class="iv-sums">
          <div><small>{{ say("Opening balance", "শুরুর ব্যালেন্স") }}</small><strong>{{ tk(data.before * side) }}</strong></div>
          <div><small>{{ heads[0] }}</small><strong>{{ tk(sum("debit")) }}</strong></div>
          <div><small>{{ heads[1] }}</small><strong>{{ tk(sum("credit")) }}</strong></div>
          <div class="good"><small>{{ say("Closing balance", "শেষ ব্যালেন্স") }}</small><strong>{{ tk(data.after * side) }}</strong></div>
        </div>
        <list-card :loading="busy" :empty="data ? '' : say('Nothing here yet', 'এখনো কিছু নেই')">
          <template #toolbar>
            <period-bar :from="from" :to="to" @pick="(a, b) => { from = a; to = b; load(); }">
              <select v-if="choice.length > 1" v-model="account" class="form-select" :aria-label="say('Account', 'অ্যাকাউন্ট')" @change="load"><option v-for="a in choice" :key="a.id" :value="a.id">{{ a.code }} {{ nm(a.name) }}</option></select>
            </period-bar>
          </template>
          <template v-if="data">
            <thead><tr><th>{{ say("Date", "তারিখ") }}</th><th>{{ say("Voucher no.", "ভাউচার নং") }}</th><th>{{ say("Particulars", "বিবরণ") }}</th><th class="num">{{ heads[0] }}</th><th class="num">{{ heads[1] }}</th><th class="num">{{ say("Balance", "ব্যালেন্স") }}</th></tr></thead>
            <tbody>
              <tr><td>{{ day(data.from) }}</td><td></td><td><b>{{ say("Opening balance", "শুরুর ব্যালেন্স") }}</b></td><td></td><td></td><td class="num">{{ tk(data.before * side) }}</td></tr>
              <tr v-for="(l, i) in data.lines" :key="i">
                <td>{{ day(l.date) }}</td><td>{{ l.voucher }}</td>
                <td class="text-wrap"><b>{{ l.against.length > 2 ? kind(l.kind) : l.against.map(nm).join(", ") || kind(l.kind) }}</b><small>{{ [kind(l.kind), l.undo && say("reversed", "উল্টো এন্ট্রি"), l.person, nm(l.memo)].filter(Boolean).join(" · ") }}</small></td>
                <td class="num">{{ l.debit ? tk(l.debit) : "" }}</td><td class="num">{{ l.credit ? tk(l.credit) : "" }}</td><td class="num">{{ tk(l.balance * side) }}</td>
              </tr>
              <tr v-if="data.cut"><td colspan="6" class="low">{{ say("Only the first 3,000 lines are shown. Choose fewer days.", "শুধু প্রথম ৩,০০০ লাইন দেখানো হচ্ছে। কম দিন বেছে নিন।") }}</td></tr>
              <tr class="sum"><td colspan="3">{{ say("Total", "মোট") }}</td><td class="num">{{ tk(sum("debit")) }}</td><td class="num">{{ tk(sum("credit")) }}</td><td class="num">{{ tk(data.after * side) }}</td></tr>
            </tbody>
          </template>
        </list-card>
      </template>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { useRoute } from "vue-router";
import NotOpen from "./NotOpen.vue";
import PeriodBar from "./PeriodBar.vue";
import ReportHead from "./ReportHead.vue";
import { day, download, get, kind, month, nm, now, say, tk } from "./books.js";

/** The ledger of any account; the cash book and the bank book are the same for the places where money is */
const props = defineProps({ book: { type: String, default: "ledger" } });
const route = useRoute();
const [from, to, account, accounts, data, loaded, closed, busy] = [ref(route.query.from || month(0)[0]), ref(route.query.to || now()), ref(null), ref([]), ref(null), ref(false), ref(false), ref(true)];
const choice = computed(() => accounts.value.filter((a) => (props.book === "cash" ? a.key === "cash" : props.book === "bank" ? a.is_money && a.key !== "cash" && (a.status === "active" || a.total) : true)));
const chosen = computed(() => nm(accounts.value.find((a) => a.id === account.value)?.name));
const title = computed(() => ({ cash: say("Cash book", "ক্যাশ বই"), bank: say("Bank book", "ব্যাংক বই"), ledger: say("Ledger", "লেজার") })[props.book]);
const period = computed(() => [chosen.value, `${day(from.value)} – ${day(to.value)}`].filter(Boolean).join(" · "));
const heads = computed(() => (props.book === "ledger" ? [say("Debit", "ডেবিট"), say("Credit", "ক্রেডিট")] : [say("Money in (Dr)", "টাকা এসেছে (ডেবিট)"), say("Money out (Cr)", "টাকা গেছে (ক্রেডিট)")]));
// what others own or give is shown as a plus
const side = computed(() => (["asset", "expense"].includes(data.value?.account.type) ? 1 : -1));
const sum = (key) => data.value.lines.reduce((n, l) => n + l[key], 0);

let turn = 0;
async function load() {
  if (!account.value || from.value > to.value) return;
  const mine = ++turn;
  busy.value = true;
  const answer = await get("reports/ledger", { from: from.value, to: to.value, account: account.value }).catch(() => null);
  if (mine === turn) [data.value, busy.value] = [answer, false];
}
get("accounts").then((d) => {
  accounts.value = d.accounts;
  loaded.value = true;
  closed.value = !d.stock;
  if (closed.value) return;
  const asked = Number(route.query.account);
  account.value = (choice.value.find((a) => a.id === asked) || (props.book === "bank" && choice.value.find((a) => a.key === "bank")) || choice.value[0])?.id;
  load();
}).catch(() => {});
watch(() => route.query.account, (id) => { if (id && choice.value.some((a) => a.id === Number(id))) { account.value = Number(id); load(); } });

const file = () => download(`${props.book}-${to.value}`, [[title.value, period.value], [say("Date", "তারিখ"), say("Voucher no.", "ভাউচার নং"), say("Particulars", "বিবরণ"), say("Name", "নাম"), say("Note", "নোট"), ...heads.value, say("Balance", "ব্যালেন্স")], ["", "", say("Opening balance", "শুরুর ব্যালেন্স"), "", "", "", "", data.value.before * side.value], ...data.value.lines.map((l) => [l.date, l.voucher, kind(l.kind), l.person, nm(l.memo), l.debit || "", l.credit || "", l.balance * side.value])]);
</script>
