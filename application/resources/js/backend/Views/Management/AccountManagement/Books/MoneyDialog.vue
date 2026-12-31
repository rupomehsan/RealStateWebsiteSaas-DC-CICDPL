<template>
  <pos-dialog :title="title" @close="$emit('close')">
    <label v-if="kinds.length > 1" class="iv-lab">{{ say("Type", "কী বাবদ") }}<select v-model="kind" class="form-control" data-first><option v-for="k in kinds" :key="k" :value="k">{{ label(k) }}</option></select></label>
    <p v-if="note" class="hint">{{ note }}</p>
    <template v-if="DUE[kind]">
      <label v-if="parties.length" class="iv-lab">{{ kind === "supplier_payment" ? say("Supplier", "সাপ্লায়ার") : say("Customer", "কাস্টমার") }}<select v-model="form.party" class="form-control"><option v-for="d in parties" :key="d.party" :value="d.party">{{ [d.name || say("No name", "নাম নেই"), d.order].filter(Boolean).join(" · ") }}: {{ tk(d.amount) }}</option></select></label>
      <p v-else-if="dues">{{ say("Nothing is due here.", "এখানে কোনো বাকি নেই।") }}</p>
    </template>
    <label v-if="kind === 'expense'" class="iv-lab">{{ say("What for", "কী বাবদ") }}
      <span class="two"><select v-model="form.account" class="form-control" data-first><option v-for="a in costs" :key="a.id" :value="a.id">{{ nm(a.name) }}</option></select><button v-if="can('accounts-configuration-edit')" type="button" class="btn btn-light" @click="adding = !adding">{{ say("New", "নতুন") }}</button></span>
    </label>
    <div v-if="adding" class="two mb-3"><input v-model.trim="fresh" maxlength="100" class="form-control" :placeholder="say('For example: Tea and snacks', 'যেমন: চা-নাস্তা')" @keydown.enter.prevent="add" /><button type="button" class="btn btn-primary" :disabled="!fresh || busy" @click="add">{{ say("Add", "যোগ করুন") }}</button></div>
    <label class="iv-lab">{{ say("How much (৳)", "কত টাকা (৳)") }}<input v-model.number="form.amount" type="number" min="0" step="any" class="form-control" @keydown.enter.prevent="save" /></label>
    <label v-if="OUT.includes(kind)" class="iv-lab">{{ kind === "transfer" ? say("From", "কোথা থেকে") : say("Paid from", "কোথা থেকে দিলেন") }}<select v-model="form.from" class="form-control"><option v-for="a in money" :key="a.id" :value="a.id">{{ nm(a.name) }}</option></select></label>
    <label v-if="IN.includes(kind)" class="iv-lab">{{ say("Into", "কোথায় রাখলেন") }}<select v-model="form.to" class="form-control"><option v-for="a in money" :key="a.id" :value="a.id">{{ nm(a.name) }}</option></select></label>
    <label v-if="kind === 'transfer'" class="iv-lab">{{ say("Charge for it, if any (৳)", "চার্জ কাটলে কত (৳)") }}<input v-model.number="form.charge" type="number" min="0" step="any" class="form-control" placeholder="0" /></label>
    <label class="iv-lab">{{ say("Date", "তারিখ") }}<input v-model="form.date" type="date" class="form-control" :min="first" :max="today" /></label>
    <label v-if="kind !== 'transfer' && !DUE[kind]" class="iv-lab">{{ say("Who (optional)", "কাকে বা কার কাছ থেকে (না লিখলেও চলে)") }}<input v-model.trim="form.person" maxlength="150" class="form-control" /></label>
    <label class="iv-lab">{{ say("Note (optional)", "নোট (না লিখলেও চলে)") }}<input v-model.trim="form.memo" maxlength="500" class="form-control" @keydown.enter.prevent="save" /></label>
    <template #footer><button type="button" class="btn btn-light" @click="$emit('close')">{{ say("Cancel", "বাতিল") }}</button><button type="button" class="btn btn-primary" :disabled="busy || !ready" @click="save">{{ say("Save", "সেভ করুন") }}</button></template>
  </pos-dialog>
</template>

<script setup>
import { computed, reactive, ref, watch } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import { can, get, kind as label, nm, say, send, tk } from "./books.js";

const props = defineProps({ title: { type: String, required: true }, kinds: { type: Array, required: true }, accounts: { type: Array, required: true }, today: { type: String, required: true }, first: { type: String, default: "" } });
const emit = defineEmits(["close", "saved", "account"]);
const kind = ref(props.kinds[0]);
/** Paid against what is open: which list of the dues it is */
const DUE = { supplier_payment: "suppliers", customer_payment: "customers", refund: "give_back" };
const OUT = ["supplier_payment", "refund", "expense", "transfer", "owner_out", "loan_back", "furniture"];
const IN = ["customer_payment", "transfer", "owner_in", "loan_in", "other_income"];
const NOTES = {
  transfer: ["For example cash you take to the bank.", "যেমন ক্যাশ থেকে ব্যাংকে জমা, বা বিকাশ থেকে ক্যাশ আউট।"], owner_out: ["Money for yourself. It is no cost, so the profit stays the same.", "নিজের জন্য নেওয়া টাকা। এটা খরচ নয়, তাই লাভ কমবে না।"],
  furniture: ["Things that last for years. They are no cost of this month.", "যা অনেক বছর টিকবে। এটা এ মাসের খরচ হিসেবে ধরা হয় না।"], loan_in: ["A loan is no profit; you have to pay it back.", "ধার লাভ নয়, শোধ করতে হবে।"],
};
const note = computed(() => (NOTES[kind.value] ? say(...NOTES[kind.value]) : ""));
const money = computed(() => props.accounts.filter((a) => a.is_money && a.status === "active"));
const costs = computed(() => props.accounts.filter((a) => a.cost && a.status === "active"));
const form = reactive({ account: costs.value[0]?.id, amount: "", from: money.value[0]?.id, to: (props.kinds[0] === "transfer" ? money.value.find((a) => a.key === "bank") : money.value[0])?.id, charge: "", date: props.today, person: "", memo: "", party: "" });
const dues = ref(null);
const parties = computed(() => (dues.value?.[DUE[kind.value]] || []).filter((d) => d.amount > 0));
if (props.kinds.some((k) => DUE[k])) get("dues").then((d) => { dues.value = d; form.party = parties.value[0]?.party || ""; }).catch(() => {});
watch(kind, () => (form.party = parties.value[0]?.party || ""));
watch(() => form.party, (party) => (form.amount = parties.value.find((d) => d.party === party)?.amount ?? ""));
const ready = computed(() => form.amount > 0 && form.date && (!DUE[kind.value] || form.party) && (kind.value !== "transfer" || form.from !== form.to));
const busy = ref(false);

const adding = ref(false);
const fresh = ref("");
async function add() {
  if (!fresh.value || busy.value) return;
  busy.value = true;
  try {
    const made = await send("accounts", { name: fresh.value, kind: "cost" });
    emit("account", { ...made, key: null, status: "active", cost: true });
    form.account = made.id;
    adding.value = false;
    fresh.value = "";
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
async function save() {
  if (busy.value || !ready.value) return;
  busy.value = true;
  try {
    if (DUE[kind.value]) await send("dues", { party: form.party, action: "pay", amount: form.amount, account: OUT.includes(kind.value) ? form.from : form.to, date: form.date, memo: form.memo || null });
    else await send(kind.value === "expense" ? "expenses" : "entries", { ...form, kind: kind.value });
    window.s_alert(say("Saved", "সেভ হয়েছে"));
    emit("saved");
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
.two { display: flex; gap: 8px; }
.two .btn { white-space: nowrap; }
</style>
