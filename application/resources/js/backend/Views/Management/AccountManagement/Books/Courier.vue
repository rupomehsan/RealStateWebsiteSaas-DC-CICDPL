<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Courier payments', 'কুরিয়ারের টাকা')" :subtitle="say('Delivered orders whose money has not reached you yet, also the ones you delivered yourself.', 'ডেলিভারি হয়েছে কিন্তু টাকা এখনো হাতে আসেনি। নিজে ডেলিভারি দেওয়া অর্ডারও এখানে থাকে।')" />
    <not-open v-if="data && !data.open" />
    <div v-else-if="data" class="grid2 cr">
      <div>
        <list-card :search="q" :placeholder="say('Order, parcel, name or phone', 'অর্ডার, পার্সেল, নাম বা ফোন')" :empty="shown.length ? '' : data.orders.length ? say('Nothing found', 'কিছু পাওয়া যায়নি') : say('All money has come in', 'সব টাকা পেয়ে গেছেন')" icon="fa-solid fa-truck" @search="q = $event">
          <thead><tr><th class="col-check"><input type="checkbox" class="form-check-input" :checked="all" :aria-label="say('Tick all', 'সব টিক দিন')" @change="tickAll" /></th><th>{{ say("Order", "অর্ডার") }}</th><th>{{ say("Customer", "কাস্টমার") }}</th><th>{{ say("Waiting", "কত দিন") }}</th><th class="num">{{ say("Amount", "টাকা") }}</th></tr></thead>
          <tbody>
            <tr v-for="o in shown" :key="o.id">
              <td class="col-check"><input :id="`o${o.id}`" v-model="ticked" type="checkbox" class="form-check-input" :value="o.id" :aria-label="o.number" /></td>
              <td><label :for="`o${o.id}`"><b>{{ o.number }}</b><small>{{ [o.courier, o.parcel].filter(Boolean).join(" · ") }}</small></label></td><td>{{ o.customer }}<small>{{ o.phone }}</small></td>
              <td :class="{ low: age(o.since, data.today) > 7 }">{{ age(o.since, data.today) }} {{ say("days", "দিন") }}</td><td class="num">{{ tk(o.amount) }}</td>
            </tr>
          </tbody>
        </list-card>
      </div>
      <form class="box" @submit.prevent="save">
        <h2>{{ say("The courier paid", "কুরিয়ার টাকা দিয়েছে") }}</h2>
        <p class="hint">{{ say("Tick the orders on its list and type what it kept.", "কুরিয়ারের তালিকার অর্ডারগুলোতে টিক দিন, আর কত কেটেছে লিখুন।") }}</p>
        <p class="total"><span>{{ say(`${ticked.length} orders`, `${ticked.length}টি অর্ডার`) }}</span><b>{{ tk(sum) }}</b></p>
        <label v-if="data.old" class="iv-lab mt-3">{{ say("From before the accounts started, open:", "হিসাব শুরুর আগের পাওনা:") }} {{ tk(data.old) }}<input v-model.number="form.old" type="number" min="0" step="any" class="form-control" placeholder="0" /></label>
        <label class="iv-lab mt-3">{{ nm("Courier charge") }} (৳)<input v-model.number="form.charge" type="number" min="0" step="any" class="form-control" placeholder="0" /></label>
        <label class="iv-lab">{{ nm("Charge for returned parcels") }} (৳)<input v-model.number="form.return_charge" type="number" min="0" step="any" class="form-control" placeholder="0" /><small v-if="data.returned">{{ say(`${data.returned} orders came back this month`, `এ মাসে ${data.returned}টি অর্ডার ফেরত এসেছে`) }}</small></label>
        <label class="iv-lab">{{ say("Where did the money come", "টাকা কোথায় এসেছে") }}<select v-model="form.account" class="form-control"><option v-for="a in data.money" :key="a.id" :value="a.id">{{ nm(a.name) }}</option></select></label>
        <label class="iv-lab">{{ say("Date", "তারিখ") }}<input v-model="form.date" type="date" class="form-control" :min="data.first" :max="data.today" /></label>
        <label class="iv-lab">{{ say("Note (optional)", "নোট (না লিখলেও চলে)") }}<input v-model.trim="form.memo" maxlength="500" class="form-control" /></label>
        <p class="total mb-3"><span>{{ say("You should have got", "আপনার পাওয়ার কথা") }}</span><strong :class="{ out: got < 0 }">{{ tk(got) }}</strong></p>
        <button v-if="can('account-transaction-create')" type="submit" class="btn btn-primary w-100" :disabled="busy || (!ticked.length && !form.old && !form.charge && !form.return_charge)">{{ say("Yes, I got this", "হ্যাঁ, এই টাকা পেয়েছি") }}</button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import NotOpen from "./NotOpen.vue";
import { age, can, get, nm, say, send, tk } from "./books.js";

const data = ref(null);
const q = ref("");
const ticked = ref([]);
const busy = ref(false);
const form = reactive({ old: "", charge: "", return_charge: "", account: null, date: "", memo: "" });
async function load() {
  data.value = await get("courier");
  if (!data.value.open) return;
  ticked.value = [];
  Object.assign(form, { old: "", charge: "", return_charge: "", memo: "", date: data.value.today, account: form.account || (data.value.money.find((a) => a.key === "bank") || data.value.money[0]).id });
}
load().catch(() => {});

const shown = computed(() => data.value.orders.filter((o) => !q.value || [o.number, o.parcel, o.customer, o.phone].some((v) => String(v || "").toLowerCase().includes(q.value.toLowerCase()))));
const all = computed(() => shown.value.length > 0 && shown.value.every((o) => ticked.value.includes(o.id)));
const tickAll = (e) => {
  const ids = shown.value.map((o) => o.id);
  ticked.value = e.target.checked ? [...new Set([...ticked.value, ...ids])] : ticked.value.filter((id) => !ids.includes(id));
};
const sum = computed(() => data.value.orders.filter((o) => ticked.value.includes(o.id)).reduce((n, o) => n + o.amount, 0));
const got = computed(() => sum.value + (form.old || 0) - (form.charge || 0) - (form.return_charge || 0));
async function save() {
  if (busy.value) return;
  busy.value = true;
  try {
    await send("courier", { ...form, orders: ticked.value });
    window.s_alert(say("Saved", "সেভ হয়েছে"));
    await load();
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
.cr { grid-template-columns: minmax(0, 1fr) 330px; }
.cr label { cursor: pointer; }
@media (max-width: 991px) { .cr { grid-template-columns: minmax(0, 1fr); } }
</style>
