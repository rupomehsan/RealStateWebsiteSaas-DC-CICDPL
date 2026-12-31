<template>
  <pos-dialog :title="`${entry.voucher} · ${kind(entry.kind)}`" @close="$emit('close')">
    <p class="facts">{{ say("Date", "তারিখ") }}: <b>{{ day(entry.date) }}</b><template v-if="entry.person"><br />{{ say("Name", "নাম") }}: <b>{{ entry.person }}</b></template><template v-if="entry.memo"><br />{{ say("Note", "নোট") }}: <router-link v-if="entry.order" :to="{ name: 'DetailsOrder', params: { id: entry.order } }">{{ entry.memo }}</router-link><b v-else>{{ nm(entry.memo) }}</b></template></p>
    <list-card plain>
        <thead><tr><th>{{ say("Account", "অ্যাকাউন্ট") }}</th><th class="num">{{ say("Debit", "ডেবিট") }}</th><th class="num">{{ say("Credit", "ক্রেডিট") }}</th></tr></thead>
        <tbody><tr v-for="(l, i) in entry.lines" :key="i"><td>{{ nm(accounts.find((a) => a.id === l.account)?.name) }}</td><td class="num">{{ l.debit ? tk(l.debit) : "" }}</td><td class="num">{{ l.credit ? tk(l.credit) : "" }}</td></tr></tbody>
      </list-card>
    <p v-if="entry.auto" class="hint mt-3 mb-0">{{ say("Written by the system. To change it, change the order, purchase or return itself.", "এটা সিস্টেম নিজে লিখেছে। বদলাতে হলে অর্ডার, কেনা বা রিটার্নটাই বদলান।") }}</p>
    <template #footer>
      <button v-if="!entry.auto && !entry.undone && !entry.undo && can('account-transaction-edit')" type="button" class="btn btn-light" :disabled="busy" @click="undo">{{ say("Cancel this voucher", "ভাউচার বাতিল করুন") }}</button>
      <button type="button" class="btn btn-primary" @click="print_voucher(entry, accounts, shop())"><i class="fa-solid fa-print" aria-hidden="true"></i> {{ say("Print", "প্রিন্ট") }}</button>
    </template>
  </pos-dialog>
</template>

<script setup>
import { ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import { can, day, kind, nm, print_voucher, say, send, shop, tk } from "./books.js";

const props = defineProps({ entry: { type: Object, required: true }, accounts: { type: Array, required: true } });
const emit = defineEmits(["close", "undone"]);
const busy = ref(false);
async function undo() {
  const e = props.entry;
  if (busy.value || !(await window.s_confirm(say(`Cancel ${e.voucher} of ${tk(e.amount)}? An opposite entry is written, nothing is deleted.`, `${tk(e.amount)} টাকার ${e.voucher} বাতিল করবেন? উল্টো একটা এন্ট্রি হবে, কিছু মুছবে না।`), say("Yes, cancel it", "হ্যাঁ, বাতিল করুন")))) return;
  busy.value = true;
  try {
    await send(`entries/${e.id}/undo`);
    window.s_alert(say("Cancelled", "বাতিল হয়েছে"));
    emit("undone");
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
.facts { line-height: 1.8; }
</style>
