<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Chart of accounts', 'চার্ট অব অ্যাকাউন্টস')" :subtitle="say('Every account of the shop with its balance. Press a name for its ledger.', 'দোকানের সব অ্যাকাউন্ট ও ব্যালেন্স। নামে চাপলে লেজার খুলবে।')">
      <template v-if="stock && edit" #actions><button type="button" class="btn btn-primary btn-sm" @click="form = { name: '', kind: 'cost' }"><i class="fa-solid fa-plus" aria-hidden="true"></i> {{ say("Add an account", "অ্যাকাউন্ট যোগ করুন") }}</button></template>
    </page-header>
    <not-open v-if="loaded && !stock" />
    <template v-else-if="loaded">
      <div v-if="stock && Math.abs(stock.books - stock.shop) >= 1" class="say"><span>{{ say(`Goods in the books: ${tk(stock.books)}. Goods in the shop at buying price: ${tk(stock.shop)}.`, `খাতায় মাল আছে ${tk(stock.books)}, দোকানে কেনা দামে মাল আছে ${tk(stock.shop)}।`) }}</span><button v-if="edit" type="button" class="btn btn-light btn-sm" :disabled="busy" @click="match">{{ say("Make them the same", "মিলিয়ে দিন") }}</button></div>
      <list-card>
          <thead><tr><th>{{ say("Code", "কোড") }}</th><th>{{ say("Account", "অ্যাকাউন্ট") }}</th><th>{{ say("Type", "ধরন") }}</th><th class="num">{{ say("Debit", "ডেবিট") }}</th><th class="num">{{ say("Credit", "ক্রেডিট") }}</th><th></th></tr></thead>
          <tbody>
            <tr v-for="a in accounts" :key="a.id" :class="{ undone: a.status !== 'active' }">
              <td>{{ a.code }}</td><td><router-link class="name" :to="{ name: 'BooksLedger', query: { account: a.id } }">{{ nm(a.name) }}</router-link></td><td>{{ say(...TYPES[a.type]) }}</td><td class="num">{{ a.total > 0 ? tk(a.total) : "" }}</td><td class="num">{{ a.total < 0 ? tk(-a.total) : "" }}</td>
              <td class="acts"><button v-if="edit" type="button" class="btn btn-light btn-sm" @click="form = { id: a.id, key: a.key, name: a.name, status: a.status, loose: !a.key || a.cost || (a.is_money && a.key !== 'cash') }">{{ say("Edit", "বদলান") }}</button></td>
            </tr>
            <tr class="sum"><td></td><td>{{ say("Total", "মোট") }}</td><td></td><td class="num">{{ tk(plus) }}</td><td class="num">{{ tk(minus) }}</td><td></td></tr>
          </tbody>
        </list-card>
    </template>

    <pos-dialog v-if="form" :title="form.id ? nm(form.name) : say('Add an account', 'অ্যাকাউন্ট যোগ করুন')" @close="form = null">
      <label v-if="!form.id" class="iv-lab">{{ say("Kind", "ধরন") }}<select v-model="form.kind" class="form-control"><option v-for="(t, key) in ADD" :key="key" :value="key">{{ say(...t) }}</option></select></label>
      <label class="iv-lab">{{ say("Name", "নাম") }}<input v-model.trim="form.name" maxlength="100" class="form-control" data-first @keydown.enter.prevent="saveAccount" /></label>
      <label v-if="form.id && form.loose" class="iv-lab">{{ say("In use", "ব্যবহার হচ্ছে") }}<select v-model="form.status" class="form-control"><option value="active">{{ say("Yes", "হ্যাঁ") }}</option><option value="inactive">{{ say("No, hide it", "না, লুকান") }}</option></select></label>
      <template #footer><button type="button" class="btn btn-light" @click="form = null">{{ say("Cancel", "বাতিল") }}</button><button type="button" class="btn btn-primary" :disabled="busy || !form.name" @click="saveAccount">{{ say("Save", "সেভ করুন") }}</button></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import NotOpen from "./NotOpen.vue";
import { TYPES, can, get, nm, say, send, tk } from "./books.js";

const ADD = { cost: ["Expense", "খরচের খাত"], money: ["Bank or mobile account", "ব্যাংক বা মোবাইল অ্যাকাউন্ট"], asset: ["Asset", "সম্পদ"], liability: ["Liability", "দায়"], income: ["Other income", "অন্যান্য আয়"] };
const edit = computed(() => can("accounts-configuration-edit"));
const [accounts, stock, form, busy, loaded] = [ref([]), ref(null), ref(null), ref(false), ref(false)];
const load = async () => { ({ accounts: accounts.value, stock: stock.value } = await get("accounts")); loaded.value = true; };
load().catch(() => {});
const plus = computed(() => accounts.value.reduce((n, a) => n + Math.max(0, a.total), 0));
const minus = computed(() => accounts.value.reduce((n, a) => n + Math.max(0, -a.total), 0));

async function run(job) {
  if (busy.value) return;
  busy.value = true;
  try {
    await job();
    window.s_alert(say("Saved", "সেভ হয়েছে"));
    await load();
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
const saveAccount = () => form.value.name && run(async () => {
  const f = form.value;
  await (f.id ? send(`accounts/${f.id}`, { name: f.name, ...(f.loose ? { status: f.status } : {}) }) : send("accounts", { name: f.name, kind: f.kind }));
  form.value = null;
});
const match = async () => (await window.s_confirm(say("Write the difference down as a stock correction?", "পার্থক্যটা স্টক সংশোধন হিসেবে লেখা হবে। ঠিক আছে?"), say("Yes", "হ্যাঁ"))) && run(() => send("stock"));
</script>
