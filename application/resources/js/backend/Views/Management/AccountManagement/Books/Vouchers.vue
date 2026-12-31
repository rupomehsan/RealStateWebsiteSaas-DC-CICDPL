<template>
  <div class="iv bk" translate="no">
    <page-header :title="say(...page.title)" :subtitle="say(...page.hint)">
      <template v-if="data.open" #actions>
        <button type="button" class="btn btn-light btn-sm" :disabled="!data.items.length" @click="file"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i> {{ say("Export", "এক্সপোর্ট") }}</button>
        <router-link v-if="type === 'receipt' && allowed" :to="{ name: 'BooksCourier' }" class="btn btn-light btn-sm">{{ say("Money from the courier", "কুরিয়ারের টাকা") }}</router-link>
        <router-link v-if="type === 'expense' && allowed" :to="{ name: 'BooksMonthly' }" class="btn btn-light btn-sm">{{ say("Monthly expenses", "মাসিক খরচ") }}</router-link>
        <button v-if="allowed" type="button" class="btn btn-primary btn-sm" @click="making = true"><i class="fa-solid fa-plus" aria-hidden="true"></i> {{ say(...page.add) }}</button>
      </template>
    </page-header>
    <not-open v-if="data.open === false" />
    <list-card v-else v-bind="list.bind" :placeholder="say('Voucher no., name or note', 'ভাউচার নং, নাম বা নোট')" :empty="data.items.length ? '' : say('Nothing here yet', 'এখনো কিছু নেই')" icon="fa-solid fa-receipt" v-on="list.on">
      <template #filters>
        <label v-if="page.list.length > 1" class="form-group">{{ say("Type", "ধরন") }}<select v-model="list.f.kind" class="form-select"><option value="">{{ say("All types", "সব ধরন") }}</option><option v-for="k in page.list" :key="k" :value="k">{{ kind(k) }}</option></select></label>
        <label class="form-group">{{ say("Account", "অ্যাকাউন্ট") }}<select v-model="list.f.account" class="form-select"><option value="">{{ say("All accounts", "সব অ্যাকাউন্ট") }}</option><option v-for="a in filters" :key="a.id" :value="a.id">{{ nm(a.name) }}</option></select></label>
        <div class="filter-grid">
          <label class="form-group">{{ say("From", "কোন দিন থেকে") }}<input v-model="list.f.from" type="date" class="form-control" /></label>
          <label class="form-group">{{ say("To", "কোন দিন পর্যন্ত") }}<input v-model="list.f.to" type="date" class="form-control" /></label>
        </div>
      </template>
      <thead><tr><th class="col-index">#</th><th>{{ say("Date", "তারিখ") }}</th><th>{{ say("Voucher no.", "ভাউচার নং") }}</th><th>{{ say(...page.what) }}</th><th>{{ say(...page.place) }}</th><th>{{ say("Name / note", "নাম / নোট") }}</th><th class="num">{{ say("Amount", "টাকা") }}</th><th class="col-actions"></th></tr></thead>
      <tbody>
        <tr v-for="(e, i) in data.items" :key="e.id" :class="{ undone: e.undone || e.undo }">
          <td class="col-index">{{ list.no(i) }}</td>
          <td>{{ day(e.date) }}<small v-if="e.by">{{ e.by }}</small></td>
          <td><button type="button" class="name" @click="viewing = e">{{ e.voucher }}</button> <span v-if="e.undone || e.undo" class="status-badge" :class="{ 'is-danger': !e.undo }">{{ e.undo ? say("Reversal", "উল্টো এন্ট্রি") : say("Cancelled", "বাতিল") }}</span></td>
          <td><b>{{ what(e) }}</b></td>
          <td>{{ place(e) }}</td>
          <td class="text-wrap">{{ e.person }}<small>{{ nm(e.memo) }}</small></td>
          <td class="num">{{ tk(e.amount) }}</td>
          <td class="col-actions"><row-menu :items="[{ label: say('View', 'দেখুন'), icon: 'fa-regular fa-eye', run: () => (viewing = e) }, { label: say('Print', 'প্রিন্ট'), icon: 'fa-solid fa-print', run: () => print_voucher(e, data.accounts, shop()) }]" /></td>
        </tr>
      </tbody>
    </list-card>

    <money-dialog v-if="making" :title="say(...page.add)" :kinds="page.make" :accounts="data.accounts" :today="data.today" :first="data.first || ''" @close="making = false" @account="data.accounts.push($event)" @saved="making = false; list.load()" />
    <voucher-dialog v-if="viewing" :entry="viewing" :accounts="data.accounts" @close="viewing = null" @undone="viewing = null; list.again()" />
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { useRoute } from "vue-router";
import MoneyDialog from "./MoneyDialog.vue";
import NotOpen from "./NotOpen.vue";
import { useList } from "../../../../shared/helpers/use_list.js";
import VoucherDialog from "./VoucherDialog.vue";
import { can, day, download, get, kind, nm, now, print_voucher, say, shop, tk } from "./books.js";

/** The money a person writes down: expenses, payments, receipts and transfers are the same page with other kinds in it */
const PAGES = {
  expense: { title: ["Expenses", "খরচ"], hint: ["What it costs to run the shop. It comes off the profit.", "দোকান চালানোর খরচ। এটা লাভ থেকে বাদ যায়।"], add: ["New expense", "নতুন খরচ"], what: ["Expense", "খরচের খাত"], place: ["Paid from", "কোথা থেকে"], make: ["expense"], list: ["expense"] },
  payment: { title: ["Payments", "পেমেন্ট (টাকা দেওয়া)"], hint: ["Money that goes out and is no expense: to suppliers, the owner, for a loan or furniture.", "যে টাকা যায় কিন্তু খরচ নয়: সাপ্লায়ার, মালিক, ধার শোধ বা ফার্নিচার।"], add: ["New payment", "নতুন পেমেন্ট"], what: ["Payment type", "কী বাবদ"], place: ["Paid from", "কোথা থেকে"], make: ["supplier_payment", "owner_out", "loan_back", "furniture", "refund"], list: ["supplier_payment", "owner_out", "loan_back", "furniture", "refund"] },
  receipt: { title: ["Receipts", "রিসিট (টাকা পাওয়া)"], hint: ["Money that comes in besides sales: dues, the owner, a loan or other income.", "বিক্রি ছাড়া যে টাকা আসে: বাকি আদায়, মালিক, ধার বা অন্যান্য আয়।"], add: ["New receipt", "নতুন রিসিট"], what: ["Receipt type", "কী বাবদ"], place: ["Received in", "কোথায় এলো"], make: ["customer_payment", "owner_in", "loan_in", "other_income"], list: ["customer_payment", "courier", "owner_in", "loan_in", "other_income"] },
  transfer: { title: ["Transfers", "ট্রান্সফার (ক্যাশ ↔ ব্যাংক)"], hint: ["Between cash, mobile accounts and the bank. The profit stays the same.", "ক্যাশ, বিকাশ ও ব্যাংকের মধ্যে টাকা সরানো। লাভ একই থাকে।"], add: ["New transfer", "নতুন ট্রান্সফার"], what: ["To", "কোথায়"], place: ["From", "কোথা থেকে"], make: ["transfer"], list: ["transfer"] },
};
const props = defineProps({ type: { type: String, required: true } });
const page = PAGES[props.type];
const allowed = computed(() => can(props.type === "expense" ? "expense-create" : "account-transaction-create"));
const list = useList(({ kind: only, ...p }) => get("entries", { ...p, kinds: only || page.list.join(",") }), { filters: { kind: "", account: "", from: "", to: "" }, data: { open: null, accounts: [], today: "", first: "" } });
const data = list.data;
const [making, viewing] = [ref(false), ref(null)];
const filters = computed(() => data.accounts.filter((a) => a.is_money || (props.type === "expense" && a.cost)));

const route = useRoute();
list.first.then(() => (making.value = Boolean(route.query.new && data.open && allowed.value)));

/** The accounts on one side of an entry; of a payment only where the money is */
const names = (e, side, money = false) => e.lines.filter((l) => l[side] > 0).map((l) => data.accounts.find((a) => a.id === l.account)).filter((a) => a && (!money || a.is_money)).map((a) => nm(a.name)).join(", ");
const what = (e) => (props.type === "expense" || props.type === "transfer" ? names(e, "debit") : kind(e.kind));
const place = (e) => (props.type === "receipt" ? names(e, "debit", true) : names(e, "credit", props.type !== "expense"));
async function file() {
  const rows = await list.everything().catch(() => null);
  rows && download(`${props.type}-${now()}`, [[say("Date", "তারিখ"), say("Voucher no.", "ভাউচার নং"), say(...page.what), say(...page.place), say("Name", "নাম"), say("Note", "নোট"), say("Amount", "টাকা"), say("State", "অবস্থা")], ...rows.map((e) => [e.date, e.voucher, what(e), place(e), e.person, nm(e.memo), e.amount, e.undo ? say("Reversal", "উল্টো এন্ট্রি") : e.undone ? say("Cancelled", "বাতিল") : ""])]);
}
</script>
