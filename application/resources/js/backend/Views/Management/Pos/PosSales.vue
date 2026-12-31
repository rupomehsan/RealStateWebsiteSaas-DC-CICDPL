<template>
  <pos-dialog title="Counter sales" wide @close="$emit('close')">
    <div class="bar">
      <input v-model="date" type="date" class="form-control" aria-label="Day" @change="load" />
      <input v-model.trim="q" type="search" class="form-control" placeholder="Receipt no., name or phone" @keydown.enter.prevent="load" />
      <button type="button" class="btn btn-light" @click="load">Search</button>
    </div>
    <div class="sums">
      <div><small>Sales</small><strong>{{ data.count }}</strong></div>
      <div><small>Total</small><strong>{{ taka(data.total) }}</strong></div>
      <div><small>Due</small><strong>{{ taka(data.due) }}</strong></div>
    </div>
    <div class="scroll">
      <table>
        <thead><tr><th>Receipt</th><th>Customer</th><th>Items</th><th>Paid by</th><th>Total</th><th></th></tr></thead>
        <tbody>
          <tr v-for="s in data.sales" :key="s.id" :class="{ gone: s.returned }">
            <td><b>{{ s.number }}</b><small>{{ clock(s.time) }}<template v-if="s.by"> · {{ s.by }}</template></small></td>
            <td>{{ s.customer }}<small>{{ s.phone }}</small></td>
            <td>{{ s.items }}</td>
            <td>{{ names(s.method) }}</td>
            <td><b>{{ taka(s.total) }}</b><small v-if="s.returned" class="red">Returned</small><small v-else-if="s.due" class="red">Due {{ taka(s.due) }}</small></td>
            <td class="acts">
              <button type="button" class="btn btn-light btn-sm" @click="reprint(s)">Print</button>
              <button v-if="s.due && can.sell" type="button" class="btn btn-light btn-sm" @click="ask(s, 'due')">Receive due</button>
              <button v-if="!s.returned && can.take_back" type="button" class="btn btn-light btn-sm" @click="ask(s, 'return')">Return</button>
            </td>
          </tr>
          <tr v-if="!data.sales.length"><td colspan="6" class="none">{{ loading ? "Loading…" : "No sales on this day" }}</td></tr>
        </tbody>
      </table>
    </div>

    <form v-if="doing" class="doing" @submit.prevent="save">
      <strong>{{ doing.kind === "due" ? "Receive due" : "Take back the whole sale" }} · {{ doing.sale.number }}</strong>
      <p v-if="doing.kind === 'return'">The products go back into the stock and the money paid is given back.</p>
      <div class="bar">
        <select v-model="doing.method" class="form-control" aria-label="Way of paying"><option v-for="m in methods" :key="m" :value="m">{{ METHOD[m] }}</option></select>
        <input v-if="doing.kind === 'due'" v-model.number="doing.amount" type="number" min="1" :max="doing.sale.due" step="any" class="form-control" aria-label="Amount received" />
        <button type="button" class="btn btn-light" @click="doing = null">Cancel</button>
        <button type="submit" class="btn btn-primary" :disabled="busy">{{ doing.kind === "due" ? "Receive" : "Take back" }}</button>
      </div>
    </form>
  </pos-dialog>
</template>

<script setup>
import axios from "axios";
import { reactive, ref } from "vue";
import PosDialog from "./PosDialog.vue";
import { METHOD, clock, print_receipt, taka } from "./receipt.js";

const props = defineProps({ methods: { type: Array, required: true }, shop: { type: Object, required: true }, can: { type: Object, required: true } });
const emit = defineEmits(["close", "changed"]);

const date = ref(new Date().toLocaleDateString("en-CA", { timeZone: "Asia/Dhaka" }));
const q = ref("");
const data = reactive({ sales: [], total: 0, count: 0, due: 0 });
const loading = ref(false);
const busy = ref(false);
const doing = ref(null);
const names = (method) => String(method || "").split(", ").map((m) => METHOD[m] || m).join(", ");

async function load() {
  loading.value = true;
  try {
    Object.assign(data, (await axios.get("pos/sales", { params: { date: date.value, q: q.value }, noCache: true })).data.data);
  } finally {
    loading.value = false;
  }
}
load();

const reprint = async (sale) => print_receipt((await axios.get(`pos/sales/${sale.id}`, { noCache: true })).data.data, props.shop);
const ask = (sale, kind) => (doing.value = { sale, kind, method: "cash", amount: sale.due });
async function save() {
  busy.value = true;
  const { sale, kind, method, amount } = doing.value;
  try {
    await axios.post(`pos/sales/${sale.id}/${kind === "due" ? "pay" : "return"}`, { method, amount });
    doing.value = null;
    window.s_alert("Saved");
    emit("changed");
    await load();
  } catch (error) {
    window.s_alert(error.response?.data?.message || "Could not save", "error");
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
.bar { display: flex; gap: 10px; }
.bar input[type="date"], .bar select { flex: 0 0 170px; }
.sums { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin: 16px 0; }
.sums div { padding: 12px 14px; border: 1px solid var(--border); border-radius: var(--radius); }
small { display: block; color: var(--text-tertiary); font-size: 0.78rem; }
.sums strong { font-size: 1.2rem; color: var(--text-primary); }
.scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 0.875rem; color: var(--text-primary); }
th { padding: 8px; font-size: 0.75rem; font-weight: 600; color: var(--text-tertiary); text-align: left; }
td { padding: 10px 8px; border-top: 1px solid var(--border); vertical-align: top; }
.acts { white-space: nowrap; text-align: right; }
.acts button + button { margin-left: 6px; }
.gone td:not(.acts) { opacity: 0.55; }
.red { color: rgb(var(--danger-fg-rgb)); }
.none { padding: 34px; text-align: center; color: var(--text-tertiary); }
.doing { position: sticky; bottom: -20px; margin: 14px -20px -20px; padding: 16px 20px; border-top: 1px solid var(--border); background: var(--surface-elevated); color: var(--text-primary); }
.doing p { margin: 6px 0 0; font-size: 0.85rem; color: var(--text-secondary); }
.doing .bar { margin-top: 10px; }
@media (max-width: 575px) { .bar { flex-wrap: wrap; } .bar input[type="date"], .bar select { flex: 1 1 100%; } }
</style>
