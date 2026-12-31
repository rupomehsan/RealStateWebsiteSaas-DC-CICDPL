<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Accounts dashboard', 'হিসাবের ড্যাশবোর্ড')" :subtitle="data?.open ? say('Sales, purchases and returns are posted by themselves.', 'বিক্রি, কেনা ও ফেরত নিজে থেকেই হিসাবে বসে।') : ''" />
    <opening v-if="data && !data.open && can('accounts-configuration-edit')" @done="opened" />
    <p v-else-if="data && !data.open" class="box">{{ say("The owner has not started the accounts yet.", "মালিক এখনো হিসাব শুরু করেননি।") }}</p>
    <template v-else-if="data">
      <div class="do">
        <router-link v-for="[route, title, icon] in quick" :key="route" :to="{ name: route, query: route === 'BooksJournalVoucher' ? {} : { new: 1 } }" class="btn" :class="route === 'BooksExpense' ? 'btn-primary' : 'btn-light'"><i :class="`fa-solid ${icon}`" aria-hidden="true"></i>{{ title }}</router-link>
      </div>
      <div v-if="data.monthly_due" class="say"><span>{{ say(`${data.monthly_due} monthly expenses are not entered for this month yet.`, `এ মাসের ${data.monthly_due}টি মাসিক খরচ এখনো লেখা হয়নি।`) }}</span><router-link :to="{ name: 'BooksMonthly' }" class="btn btn-primary btn-sm">{{ say("Enter them", "এখন লিখুন") }}</router-link></div>
      <div v-if="data.without_cost.products || data.without_cost.sold" class="say">
        <span>{{ data.without_cost.sold ? say(`Goods for ${tk(data.without_cost.sold)} were sold this month without a buying price, so the profit below is too high.`, `এ মাসে ${tk(data.without_cost.sold)} টাকার মাল কেনা দাম ছাড়া বিক্রি হয়েছে, তাই নিচের লাভ আসলের চেয়ে বেশি দেখাচ্ছে।`) : say(`${data.without_cost.products} products have no buying price. Without it their profit cannot be known.`, `${data.without_cost.products}টি পণ্যে কেনা দাম লেখা নেই। না লিখলে লাভ জানা যাবে না।`) }}</span>
        <router-link :to="{ name: 'AllProductStock' }" class="btn btn-light btn-sm">{{ say("See the products", "পণ্যগুলো দেখুন") }}</router-link>
      </div>

      <section>
        <h2>{{ say("Cash and bank", "ক্যাশ ও ব্যাংক") }}</h2>
        <div class="iv-sums">
          <div v-for="m in data.money.filter((x, i) => i === 0 || x.amount || x.key === 'bank')" :key="m.id" :class="{ bad: m.amount < 0 }"><small>{{ nm(m.name) }}</small><strong>{{ tk(m.amount) }}</strong></div>
          <div class="good"><small>{{ say("Total", "মোট") }}</small><strong>{{ tk(together) }}</strong></div>
        </div>
        <button v-if="can('account-transaction-create')" type="button" class="btn btn-light btn-sm" @click="count = { account: data.money[0].id, counted: '' }">{{ say("Count the money", "টাকা গুনে মেলান") }}</button>
      </section>

      <section>
        <h2>{{ say("Profit & loss", "লাভ-ক্ষতি") }}</h2>
        <p class="hint">{{ say("After the buying price and all expenses you have entered.", "কেনা দাম আর আপনার লেখা সব খরচ বাদ দেওয়ার পর।") }}</p>
        <div class="iv-sums">
          <div :class="data.day.profit < 0 ? 'bad' : 'good'"><small>{{ say("Today", "আজ") }}</small><strong>{{ tk(data.day.profit) }}</strong><small>{{ say("Sales", "বিক্রি") }} {{ tk(data.day.sales) }}</small></div>
          <div><small>{{ say("Sales this month", "এ মাসের বিক্রি") }}</small><strong>{{ tk(data.month.sales) }}</strong></div>
          <div><small>{{ say("Gross profit", "কেনা দাম বাদে লাভ") }}</small><strong>{{ tk(data.month.gross) }}</strong></div>
          <div><small>{{ say("Expenses this month", "এ মাসের খরচ") }}</small><strong>{{ tk(data.month.costs) }}</strong></div>
          <div :class="data.month.profit < 0 ? 'bad' : 'good'"><small>{{ say("Net profit this month", "এ মাসের নিট লাভ") }}</small><strong>{{ tk(data.month.profit) }}</strong><small v-if="data.last_month.any">{{ say("Last month", "গত মাসে") }} {{ tk(data.last_month.profit) }}</small></div>
        </div>
      </section>

      <section>
        <h2>{{ say("Receivable, payable and stock", "পাওনা, দেনা ও মাল") }}</h2>
        <div class="iv-sums">
          <router-link class="tile" :to="{ name: 'BooksCourier' }"><small>{{ nm("Courier receivable") }}</small><strong>{{ tk(data.courier) }}</strong></router-link>
          <router-link class="tile" :to="{ name: 'BooksReceivable' }"><small>{{ nm("Accounts receivable") }}</small><strong>{{ tk(data.customers) }}</strong></router-link>
          <router-link class="tile" :to="{ name: 'BooksPayable' }"><small>{{ nm("Accounts payable") }}</small><strong>{{ tk(data.suppliers) }}</strong></router-link>
          <div v-if="data.loan"><small>{{ nm("Loans payable") }}</small><strong>{{ tk(data.loan) }}</strong></div>
          <div><small>{{ nm("Inventory") }}</small><strong>{{ tk(data.stock) }}</strong><small>{{ say("at buying price", "কেনা দামে") }}</small></div>
        </div>
      </section>

      <section v-if="recent.items.length">
        <h2>{{ say("Recent transactions", "সর্বশেষ লেনদেন") }}</h2>
        <list-card>
            <thead><tr><th>{{ say("Date", "তারিখ") }}</th><th>{{ say("Voucher no.", "ভাউচার নং") }}</th><th>{{ say("Type", "ধরন") }}</th><th>{{ say("Name / note", "নাম / নোট") }}</th><th class="num">{{ say("Amount", "টাকা") }}</th></tr></thead>
            <tbody><tr v-for="e in recent.items.slice(0, 8)" :key="e.id" :class="{ undone: e.undone || e.undo }"><td>{{ day(e.date) }}</td><td><button type="button" class="name" @click="viewing = e">{{ e.voucher }}</button></td><td>{{ kind(e.kind) }}</td><td>{{ [e.person, nm(e.memo)].filter(Boolean).join(" · ") }}</td><td class="num">{{ tk(e.amount) }}</td></tr></tbody>
          </list-card>
        <router-link :to="{ name: 'BooksJournal' }" class="btn btn-light btn-sm mt-2">{{ say("All transactions", "সব লেনদেন") }}</router-link>
      </section>
    </template>

    <voucher-dialog v-if="viewing" :entry="viewing" :accounts="recent.accounts" @close="viewing = null" @undone="viewing = null; load()" />
    <pos-dialog v-if="count" :title="say('Count the money', 'টাকা গুনে মেলান')" @close="count = null">
      <label class="iv-lab">{{ say("Where", "কোথায়") }}<select v-model="count.account" class="form-control"><option v-for="m in data.money" :key="m.id" :value="m.id">{{ nm(m.name) }}</option></select></label>
      <p>{{ say("The books say", "খাতায় আছে") }}: <b>{{ tk(expected) }}</b></p>
      <label class="iv-lab">{{ say("How much is really there (৳)", "গুনে কত পেলেন (৳)") }}<input v-model.number="count.counted" type="number" min="0" step="any" class="form-control" data-first @keydown.enter.prevent="saveCount" /></label>
      <p v-if="count.counted !== ''" :class="gap ? 'low' : 'plus'">{{ gap ? (gap > 0 ? say("Over", "বেশি") : say("Short", "কম")) + ": " + tk(Math.abs(gap)) : say("It is exactly right", "একদম মিলে গেছে") }}</p>
      <template #footer><button type="button" class="btn btn-light" @click="count = null">{{ say("Cancel", "বাতিল") }}</button><button type="button" class="btn btn-primary" :disabled="busy || count.counted === ''" @click="saveCount">{{ say("Save", "সেভ করুন") }}</button></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import Opening from "./Opening.vue";
import VoucherDialog from "./VoucherDialog.vue";
import { can, day, get, kind, nm, say, send, tk } from "./books.js";

const data = ref(null);
const recent = ref({ items: [], accounts: [] });
const viewing = ref(null);
const load = async () => {
  data.value = await get();
  if (data.value.open) recent.value = await get("entries");
};
load().catch(() => {});
const opened = () => load().catch(() => {});
const quick = computed(() => [
  ...(can("expense-create") ? [["BooksExpense", say("New expense", "নতুন খরচ"), "fa-plus"]] : []),
  ...(can("account-transaction-create") ? [["BooksPayment", say("New payment", "নতুন পেমেন্ট"), "fa-arrow-up"], ["BooksReceipt", say("New receipt", "নতুন রিসিট"), "fa-arrow-down"], ["BooksTransfer", say("New transfer", "নতুন ট্রান্সফার"), "fa-right-left"]] : []),
  ...(can("accounts-configuration-edit") ? [["BooksJournalVoucher", say("Journal voucher", "জার্নাল ভাউচার"), "fa-file-pen"]] : []),
]);
const together = computed(() => data.value.money.reduce((n, m) => n + m.amount, 0));

const count = ref(null);
const busy = ref(false);
const expected = computed(() => data.value.money.find((m) => m.id === count.value.account)?.amount || 0);
const gap = computed(() => Math.round(((count.value.counted || 0) - expected.value) * 100) / 100);
async function saveCount() {
  if (busy.value || count.value.counted === "") return;
  busy.value = true;
  try {
    await send("count", count.value);
    count.value = null;
    window.s_alert(say("Saved", "সেভ হয়েছে"));
    await load();
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
</script>
