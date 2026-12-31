<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Monthly expenses', 'মাসিক খরচ')" :subtitle="say('Set them once. Press “Paid” when you have paid and the expense voucher is written.', 'একবার ঠিক করে রাখুন। টাকা দেওয়ার পর “দিয়েছি” চাপলেই খরচের ভাউচার হয়ে যাবে।')" />
    <not-open v-if="data.open === false" />
    <template v-else-if="data.open">
      <list-card>
          <thead><tr><th>{{ say("Expense", "খরচের খাত") }}</th><th class="num">{{ say("Every month", "প্রতি মাসে") }}</th><th></th></tr></thead>
          <tbody>
            <tr v-for="c in monthly" :key="c.id">
              <td><b>{{ nm(c.name) }}</b><small>{{ c.wear ? say("No money leaves; the decoration is worth less every month", "টাকা যায় না, ডেকোরেশনের দাম মাসে মাসে কমে") : say(`Around day ${c.day} of the month`, `মাসের ${c.day} তারিখের দিকে`) }}</small></td>
              <td class="num">{{ tk(c.amount) }}</td>
              <td class="acts">
                <span v-if="c.done" class="status-badge is-success">{{ say("Done this month", "এ মাসে লেখা হয়েছে") }}</span>
                <template v-if="can('expense-create')">
                  <button v-if="!c.done" type="button" class="btn btn-primary btn-sm" @click="paying = { ...c, from: cash, date: data.today }">{{ c.wear ? say("Write down", "লিখুন") : say("Paid", "দিয়েছি") }}</button>
                  <button type="button" class="btn btn-light btn-sm" @click="editing = { ...c }">{{ say("Edit", "বদলান") }}</button>
                </template>
              </td>
            </tr>
            <tr v-if="!monthly.length"><td class="none">{{ say("No monthly costs yet", "এখনো কোনো মাসিক খরচ নেই") }}</td></tr>
          </tbody>
        </list-card>
      <button v-if="can('expense-create')" type="button" class="btn btn-light btn-sm mt-2" @click="editing = { account: costs[0]?.id, name: '', amount: '', day: 5 }">+ {{ say("Add a monthly cost", "মাসিক খরচ যোগ করুন") }}</button>
    </template>

    <pos-dialog v-if="paying" :title="nm(paying.name)" @close="paying = null">
      <label class="iv-lab">{{ say("How much this month (৳)", "এ মাসে কত (৳)") }}<input v-model.number="paying.amount" type="number" min="0" step="any" class="form-control" data-first @keydown.enter.prevent="pay" /></label>
      <label v-if="!paying.wear" class="iv-lab">{{ say("Paid from", "কোথা থেকে দিলেন") }}<select v-model="paying.from" class="form-control"><option v-for="a in money" :key="a.id" :value="a.id">{{ nm(a.name) }}</option></select></label>
      <label class="iv-lab">{{ say("Date", "তারিখ") }}<input v-model="paying.date" type="date" class="form-control" :min="data.first" :max="data.today" /></label>
      <label v-if="!paying.wear" class="iv-lab">{{ say("Who (optional)", "কাকে (না লিখলেও চলে)") }}<input v-model.trim="paying.person" maxlength="150" class="form-control" /></label>
      <template #footer><button type="button" class="btn btn-light" @click="paying = null">{{ say("Cancel", "বাতিল") }}</button><button type="button" class="btn btn-primary" :disabled="busy || !(paying.amount > 0)" @click="pay">{{ say("Save", "সেভ করুন") }}</button></template>
    </pos-dialog>

    <pos-dialog v-if="editing" :title="editing.id ? nm(editing.name) : say('A cost of every month', 'মাসিক খরচ')" @close="editing = null">
      <label v-if="!editing.id" class="iv-lab">{{ say("What for", "কী বাবদ") }}<select v-model="editing.account" class="form-control" data-first><option v-for="a in costs" :key="a.id" :value="a.id">{{ nm(a.name) }}</option></select></label>
      <label class="iv-lab">{{ say("Name (for example the staff member)", "নাম (যেমন স্টাফের নাম)") }}<input v-model.trim="editing.name" maxlength="100" class="form-control" /></label>
      <label class="iv-lab">{{ say("Every month (৳)", "প্রতি মাসে (৳)") }}<input v-model.number="editing.amount" type="number" min="0" step="any" class="form-control" @keydown.enter.prevent="keep" /></label>
      <label class="iv-lab">{{ say("Day of the month", "মাসের কত তারিখে") }}<input v-model.number="editing.day" type="number" min="1" max="28" class="form-control" /></label>
      <template #footer><button v-if="editing.id" type="button" class="btn btn-light" :disabled="busy" @click="stop">{{ say("Stop this one", "এটা বন্ধ করুন") }}</button><button type="button" class="btn btn-primary" :disabled="busy || !(editing.amount > 0)" @click="keep">{{ say("Save", "সেভ করুন") }}</button></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import NotOpen from "./NotOpen.vue";
import { can, get, nm, say, send, tk } from "./books.js";

const data = reactive({ open: null, accounts: [], today: "", first: "" });
const monthly = ref([]);
const busy = ref(false);
const [paying, editing] = [ref(null), ref(null)];
const money = computed(() => data.accounts.filter((a) => a.is_money && a.status === "active"));
const costs = computed(() => data.accounts.filter((a) => a.cost && a.status === "active"));
const cash = computed(() => money.value[0]?.id);
Promise.all([get("monthly"), get("entries", { kinds: "expense" })]).then(([m, d]) => { monthly.value = m.items; Object.assign(data, d); }).catch(() => {});

async function run(job) {
  if (busy.value) return;
  busy.value = true;
  try {
    monthly.value = (await job()).items;
    window.s_alert(say("Saved", "সেভ হয়েছে"));
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
const pay = () => paying.value.amount > 0 && run(async () => { const d = await send(`monthly/${paying.value.id}/pay`, paying.value); paying.value = null; return d; });
const keep = () => editing.value.amount > 0 && run(async () => { const d = await send("monthly", editing.value); editing.value = null; return d; });
const stop = async () => (await window.s_confirm(say("Stop this monthly cost? What is written down stays.", "এই মাসিক খরচ বন্ধ করবেন? আগের লেখাগুলো থেকে যাবে।"), say("Stop it", "বন্ধ করুন"))) && run(async () => { const d = await send(`monthly/${editing.value.id}/stop`); editing.value = null; return d; });
</script>
