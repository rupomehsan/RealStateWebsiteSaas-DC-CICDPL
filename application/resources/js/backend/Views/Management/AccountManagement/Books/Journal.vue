<template>
  <div class="iv bk bk-print" translate="no">
    <report-head :title="say('Journal', 'জার্নাল')" :period="say('Every transaction, day by day', 'প্রতিদিনের সব লেনদেন')" :ready="!!data.items.length" @file="file" />
    <not-open v-if="data.open === false" />
    <list-card v-else v-bind="list.bind" :placeholder="say('Voucher no., name or note', 'ভাউচার নং, নাম বা নোট')" :empty="data.items.length ? '' : say('Nothing in these days', 'এই দিনগুলোতে কিছু নেই')" icon="fa-solid fa-book" v-on="list.on">
      <template #toolbar><period-bar :from="list.f.from" :to="list.f.to" @pick="(from, to) => list.on.apply(Object.assign(list.f, { from, to }))" /></template>
      <thead><tr><th>{{ say("Date", "তারিখ") }}</th><th>{{ say("Particulars", "বিবরণ") }}</th><th class="num">{{ say("Debit", "ডেবিট") }}</th><th class="num">{{ say("Credit", "ক্রেডিট") }}</th></tr></thead>
      <tbody>
        <template v-for="e in data.items" :key="e.id">
          <tr class="head"><td>{{ day(e.date) }}</td><td colspan="3"><button type="button" class="name" @click="viewing = e">{{ e.voucher }}</button> · {{ [kind(e.kind), e.undo && say("reversal", "উল্টো এন্ট্রি"), e.person, nm(e.memo)].filter(Boolean).join(" · ") }}</td></tr>
          <tr v-for="(l, i) in e.lines" :key="i"><td></td><td :class="{ right: l.credit }">{{ name(l) }}</td><td class="num">{{ l.debit ? tk(l.debit) : "" }}</td><td class="num">{{ l.credit ? tk(l.credit) : "" }}</td></tr>
        </template>
      </tbody>
    </list-card>
    <voucher-dialog v-if="viewing" :entry="viewing" :accounts="data.accounts" @close="viewing = null" @undone="viewing = null; list.again()" />
  </div>
</template>

<script setup>
import { ref } from "vue";
import NotOpen from "./NotOpen.vue";
import { useList } from "../../../../shared/helpers/use_list.js";
import PeriodBar from "./PeriodBar.vue";
import ReportHead from "./ReportHead.vue";
import VoucherDialog from "./VoucherDialog.vue";
import { day, download, get, kind, month, nm, now, say, tk } from "./books.js";

const list = useList((p) => get("entries", p), { filters: { from: month(0)[0], to: now() }, data: { open: null, accounts: [] } });
const [data, viewing] = [list.data, ref(null)];
const name = (l) => nm(data.accounts.find((a) => a.id === l.account)?.name);
/** All pages of these days, not only the one on the screen */
async function file() {
  const items = await list.everything().catch(() => null);
  if (!items) return;
  download(`journal-${list.f.to}`, [[say("Date", "তারিখ"), say("Voucher no.", "ভাউচার নং"), say("Type", "ধরন"), say("Name", "নাম"), say("Note", "নোট"), say("Account", "অ্যাকাউন্ট"), say("Debit", "ডেবিট"), say("Credit", "ক্রেডিট")], ...items.flatMap((e) => e.lines.map((l) => [e.date, e.voucher, kind(e.kind), e.person, nm(e.memo), name(l), l.debit || "", l.credit || ""]))]);
}
</script>

<style scoped>
.right { padding-left: 44px !important; }
</style>
