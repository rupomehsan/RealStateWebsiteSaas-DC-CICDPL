<template>
  <div class="iv bk" translate="no">
    <page-header :title="side === 'customer' ? say('Customer due', 'কাস্টমারের বাকি') : say('Supplier due', 'সাপ্লায়ারের দেনা')" :subtitle="side === 'customer' ? say('Accounts receivable: who still has to pay you.', 'কার কাছে কত টাকা পাবেন।') : say('Accounts payable: whom you still have to pay.', 'কোন সাপ্লায়ারকে কত টাকা দিতে হবে।')" />
    <not-open v-if="data && !data.open" />
    <template v-else-if="data">
      <div class="iv-sums">
        <template v-if="side === 'customer'">
          <div class="good"><small>{{ nm("Accounts receivable") }}</small><strong>{{ tk(sum(data.customers)) }}</strong></div>
          <router-link class="tile" :to="{ name: 'BooksCourier' }"><small>{{ nm("Courier receivable") }}</small><strong>{{ tk(data.courier) }}</strong></router-link>
          <div v-if="data.give_back.length" class="bad"><small>{{ say("To give back to customers", "কাস্টমারকে ফেরত দিতে হবে") }}</small><strong>{{ tk(sum(data.give_back)) }}</strong></div>
        </template>
        <template v-else>
          <div class="bad"><small>{{ nm("Accounts payable") }}</small><strong>{{ tk(sum(data.suppliers)) }}</strong></div>
          <div v-if="data.loan" class="bad"><small>{{ nm("Loans payable") }}</small><strong>{{ tk(data.loan) }}</strong></div>
        </template>
      </div>
      <section v-for="list in lists" :key="list.title">
        <h2>{{ list.title }}</h2>
        <p v-if="list.hint" class="hint">{{ list.hint }}</p>
        <list-card :search="q" :placeholder="say('Name, phone or order', 'নাম, ফোন বা অর্ডার')" :empty="shown(list).length ? '' : list.rows.length ? say('Nothing found', 'কিছু পাওয়া যায়নি') : list.empty" icon="fa-solid fa-hand-holding-dollar" @search="q = $event">
          <thead><tr><th class="col-index">#</th><th>{{ side === "customer" ? say("Customer", "কাস্টমার") : say("Supplier", "সাপ্লায়ার") }}</th><th>{{ say("Waiting", "কত দিন") }}</th><th class="num">{{ say("Amount", "টাকা") }}</th><th></th></tr></thead>
          <tbody>
            <tr v-for="(d, i) in shown(list)" :key="d.party">
              <td class="col-index">{{ i + 1 }}</td>
              <td><b>{{ d.name || say("No name", "নাম নেই") }}</b><small>{{ [d.phone, d.order].filter(Boolean).join(" · ") }}</small></td><td>{{ age(d.since, data.today) }} {{ say("days", "দিন") }}<small>{{ day(d.since) }}</small></td>
              <td class="num">{{ tk(Math.abs(d.amount)) }}<small v-if="d.amount < 0">{{ say("Paid in advance", "আগাম দেওয়া") }}</small></td>
              <td class="acts"><button v-if="can('account-transaction-create')" type="button" class="btn btn-primary btn-sm" @click="start(d, list)">{{ d.amount < 0 ? say("Got it back", "ফেরত পেয়েছি") : list.button }}</button></td>
            </tr>
          </tbody>
        </list-card>
      </section>
    </template>

    <pos-dialog v-if="form" :title="form.name || form.title" @close="form = null">
      <p>{{ say("Open", "বাকি আছে") }}: <b>{{ tk(form.open) }}</b></p>
      <label class="iv-lab">{{ say("What happened", "কী হলো") }}<select v-model="form.action" class="form-control"><option value="pay">{{ form.button }}</option><option value="forget">{{ say("It will never be paid", "এই টাকা আর লেনদেন হবে না") }}</option></select></label>
      <label class="iv-lab">{{ say("How much (৳)", "কত টাকা (৳)") }}<input v-model.number="form.amount" type="number" min="0" :max="form.open" step="any" class="form-control" data-first @keydown.enter.prevent="save" /></label>
      <label v-if="form.action === 'pay'" class="iv-lab">{{ say("Cash, bKash or bank", "ক্যাশ, বিকাশ না ব্যাংক") }}<select v-model="form.account" class="form-control"><option v-for="a in data.money" :key="a.id" :value="a.id">{{ nm(a.name) }}</option></select></label>
      <label class="iv-lab">{{ say("Date", "তারিখ") }}<input v-model="form.date" type="date" class="form-control" :min="data.first" :max="data.today" /></label>
      <template #footer><button type="button" class="btn btn-light" @click="form = null">{{ say("Cancel", "বাতিল") }}</button><button type="button" class="btn btn-primary" :disabled="busy || !(form.amount > 0)" @click="save">{{ say("Save", "সেভ করুন") }}</button></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import NotOpen from "./NotOpen.vue";
import { age, can, day, get, nm, say, send, tk } from "./books.js";

const props = defineProps({ side: { type: String, required: true } });
const data = ref(null);
const form = ref(null);
const q = ref("");
const shown = (list) => list.rows.filter((d) => !q.value || [d.name, d.phone, d.order].some((v) => String(v || "").toLowerCase().includes(q.value.toLowerCase())));
const busy = ref(false);
const load = async () => (data.value = await get("dues"));
load().catch(() => {});
const sum = (rows) => rows.reduce((n, d) => n + d.amount, 0);
const lists = computed(() => (props.side === "customer" ? [
  { title: nm("Accounts receivable"), rows: data.value.customers, button: say("Money received", "টাকা পেয়েছি"), empty: say("Nobody owes you anything", "কারো কাছে বাকি নেই") },
  ...(data.value.give_back.length ? [{ title: say("To give back to customers", "কাস্টমারকে ফেরত দিতে হবে"), hint: say("They paid for an order that came back.", "টাকা দিয়েছিলেন, কিন্তু অর্ডারটা ফেরত এসেছে।"), rows: data.value.give_back, button: say("Given back", "ফেরত দিয়েছি"), empty: "" }] : []),
] : [
  { title: nm("Accounts payable"), rows: data.value.suppliers, button: say("Money paid", "টাকা দিয়েছি"), empty: say("You owe nobody anything", "কারো কাছে দেনা নেই") },
]));
const start = (d, list) => (form.value = { party: d.party, name: d.name, title: list.title, button: d.amount < 0 ? say("Got it back", "ফেরত পেয়েছি") : list.button, open: Math.abs(d.amount), action: "pay", amount: Math.abs(d.amount), account: data.value.money[0].id, date: data.value.today });
async function save() {
  if (busy.value || !(form.value.amount > 0)) return;
  busy.value = true;
  try {
    const { party, action, amount, account, date } = form.value;
    await send("dues", { party, action, amount, account, date });
    form.value = null;
    window.s_alert(say("Saved", "সেভ হয়েছে"));
    await load();
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
</script>
