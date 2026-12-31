<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Journal voucher', 'জার্নাল ভাউচার')" :subtitle="say('For what no other voucher covers. Debit and credit must be the same.', 'যা অন্য কোনো ভাউচারে পড়ে না, তার জন্য। ডেবিট ও ক্রেডিট সমান হতে হবে।')" />
    <not-open v-if="data.open === false" />
    <form v-if="data.open && edit" class="box" @submit.prevent="write">
      <div class="grid3">
        <label class="iv-lab">{{ say("Date", "তারিখ") }}<input v-model="voucher.date" type="date" class="form-control" :min="data.first" :max="data.today" /></label>
        <label class="iv-lab">{{ say("Note", "নোট") }}<input v-model.trim="voucher.memo" maxlength="500" class="form-control" /></label>
      </div>
      <list-card class="mb-3">
          <thead><tr><th>{{ say("Account", "অ্যাকাউন্ট") }}</th><th>{{ say("Debit", "ডেবিট") }}</th><th>{{ say("Credit", "ক্রেডিট") }}</th></tr></thead>
          <tbody>
            <tr v-for="(l, i) in voucher.lines" :key="i"><td><select v-model="l.account" class="form-control" :aria-label="say('Account', 'অ্যাকাউন্ট')"><option v-for="a in free" :key="a.id" :value="a.id">{{ a.code }} {{ nm(a.name) }}</option></select></td><td><input v-model.number="l.debit" type="number" min="0" step="any" class="form-control" :aria-label="say('Debit', 'ডেবিট')" @input="l.credit = ''" /></td><td><input v-model.number="l.credit" type="number" min="0" step="any" class="form-control" :aria-label="say('Credit', 'ক্রেডিট')" @input="l.debit = ''" /></td></tr>
            <tr class="sum"><td><button type="button" class="btn btn-light btn-sm" @click="voucher.lines.push({ account: null, debit: '', credit: '' })">+ {{ say("Add a line", "লাইন যোগ করুন") }}</button></td><td>{{ tk(debit) }}</td><td>{{ tk(credit) }}</td></tr>
          </tbody>
        </list-card>
      <button type="submit" class="btn btn-primary" :disabled="busy || !debit || Math.abs(debit - credit) > 0.004 || voucher.lines.some((l) => (l.debit || l.credit) && !l.account)">{{ say("Save", "সেভ করুন") }}</button>
    </form>
    <section v-if="data.open !== false" class="mt-4">
      <h2>{{ say("Journal vouchers so far", "এ পর্যন্ত জার্নাল ভাউচার") }}</h2>
      <list-card v-bind="list.bind" :placeholder="say('Voucher no., name or note', 'ভাউচার নং, নাম বা নোট')" :empty="data.items.length ? '' : say('Nothing here yet', 'এখনো কিছু নেই')" icon="fa-solid fa-file-pen" v-on="list.on">
        <thead><tr><th class="col-index">#</th><th>{{ say("Date", "তারিখ") }}</th><th>{{ say("Voucher no.", "ভাউচার নং") }}</th><th>{{ say("Type / note", "ধরন / নোট") }}</th><th class="num">{{ say("Amount", "টাকা") }}</th><th class="col-actions"></th></tr></thead>
        <tbody>
          <tr v-for="(e, i) in data.items" :key="e.id" :class="{ undone: e.undone || e.undo }">
            <td class="col-index">{{ list.no(i) }}</td><td>{{ day(e.date) }}</td><td><button type="button" class="name" @click="viewing = e">{{ e.voucher }}</button> <span v-if="e.undone || e.undo" class="status-badge" :class="{ 'is-danger': !e.undo }">{{ e.undo ? say("Reversal", "উল্টো এন্ট্রি") : say("Cancelled", "বাতিল") }}</span></td><td class="text-wrap"><b>{{ kind(e.kind) }}</b><small>{{ nm(e.memo) }}</small></td><td class="num">{{ tk(e.amount) }}</td>
            <td class="col-actions"><row-menu :items="[{ label: say('View', 'দেখুন'), icon: 'fa-regular fa-eye', run: () => (viewing = e) }, { label: say('Print', 'প্রিন্ট'), icon: 'fa-solid fa-print', run: () => print_voucher(e, data.accounts, shop()) }]" /></td>
          </tr>
        </tbody>
      </list-card>
    </section>
    <voucher-dialog v-if="viewing" :entry="viewing" :accounts="data.accounts" @close="viewing = null" @undone="viewing = null; list.again()" />
  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import NotOpen from "./NotOpen.vue";
import { useList } from "../../../../shared/helpers/use_list.js";
import VoucherDialog from "./VoucherDialog.vue";
import { can, day, get, kind, nm, print_voucher, say, send, shop, tk } from "./books.js";

const edit = computed(() => can("accounts-configuration-edit"));
const list = useList((p) => get("entries", { ...p, kinds: "journal,write_off,cash_count,stock_change,opening" }), { data: { open: null, accounts: [], today: "", first: "" } });
const data = list.data;
const [viewing, busy] = [ref(null), ref(false)];
list.first.then(() => (voucher.date = data.today));

async function run(job) {
  if (busy.value) return;
  busy.value = true;
  try {
    await job();
    window.s_alert(say("Saved", "সেভ হয়েছে"));
    await list.load();
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
const HELD = ["customer_due", "courier_due", "supplier_due", "stock"];
const free = computed(() => data.accounts.filter((a) => a.status === "active" && !HELD.includes(a.key)));
const empty = () => [{ account: null, debit: "", credit: "" }, { account: null, debit: "", credit: "" }];
const voucher = reactive({ date: "", memo: "", lines: empty() });
const side = (key) => Math.round(voucher.lines.reduce((n, l) => n + (l[key] || 0), 0) * 100) / 100;
const [debit, credit] = [computed(() => side("debit")), computed(() => side("credit"))];
const write = () => run(async () => {
  await send("journal", { ...voucher, lines: voucher.lines.filter((l) => l.debit || l.credit) });
  Object.assign(voucher, { memo: "", lines: empty() });
});
</script>
