<template>
  <pos-dialog title="Payment" @close="$emit('close')">
    <div class="total"><span>To pay</span><strong>{{ taka(total) }}</strong></div>

    <div v-for="(row, i) in rows" :key="i" class="line">
      <div class="methods" role="radiogroup" aria-label="Way of paying">
        <button v-for="m in methods" :key="m" type="button" role="radio" :aria-checked="row.method === m" :class="{ on: row.method === m }" @click="row.method = m">{{ METHOD[m] }}</button>
      </div>
      <div class="boxes">
        <label>Amount received<input v-model.number="row.amount" :data-first="i === 0 ? '' : null" type="number" min="0" step="any" class="form-control" @focus="$event.target.select()" @keydown.enter.prevent="finish" /></label>
        <label v-if="row.method !== 'cash'">Transaction no. (optional)<input v-model.trim="row.trx" type="text" maxlength="100" class="form-control" @keydown.enter.prevent="finish" /></label>
        <button v-if="rows.length > 1" type="button" class="btn btn-light btn-sm drop" aria-label="Remove this payment" @click="rows.splice(i, 1)"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
      </div>
      <div v-if="row.method === 'cash' && rows.length === 1" class="notes">
        <button v-for="n in notes" :key="n" type="button" @click="row.amount = n">{{ taka(n) }}</button>
      </div>
    </div>
    <button v-if="rows.length < 3" type="button" class="btn btn-link btn-sm p-0" @click="split">+ Split into two payments</button>

    <div class="result" :class="{ due: due > 0 }">
      <span>{{ due > 0 ? "Due" : "Change" }}</span><strong>{{ taka(due > 0 ? due : change) }}</strong>
    </div>
    <p v-if="due > 0 && !phone" class="warn">Enter the customer's phone number to leave an amount due.</p>
    <p v-if="over" class="warn">bKash, Nagad or card cannot be more than the total.</p>

    <template #footer>
      <button type="button" class="btn btn-light" @click="$emit('close')">Back</button>
      <button type="button" class="btn btn-primary" :disabled="busy || over || (due > 0 && !phone)" @click="finish">
        <span v-if="busy" class="spinner-border spinner-border-sm" aria-hidden="true"></span> Complete sale
      </button>
    </template>
  </pos-dialog>
</template>

<script setup>
import { computed, reactive } from "vue";
import PosDialog from "./PosDialog.vue";
import { METHOD, taka } from "./receipt.js";

const props = defineProps({ total: { type: Number, required: true }, methods: { type: Array, required: true }, phone: { type: String, default: "" }, busy: Boolean });
const emit = defineEmits(["close", "pay"]);

const rows = reactive([{ method: "cash", amount: props.total, trx: "" }]);
const sum = (list) => list.reduce((all, row) => all + (Number(row.amount) || 0), 0);
const other = computed(() => sum(rows.filter((r) => r.method !== "cash")));
const over = computed(() => other.value > props.total + 0.001);
const given = computed(() => sum(rows));
const due = computed(() => Math.max(0, Math.round((props.total - given.value) * 100) / 100));
const change = computed(() => (over.value ? 0 : Math.max(0, Math.round((given.value - props.total) * 100) / 100)));
/** the exact amount and the notes people usually hand over */
const notes = computed(() => [...new Set([props.total, ...[100, 500, 1000].map((n) => Math.ceil((props.total + 0.01) / n) * n)])].filter((n) => n >= props.total).slice(0, 4));

function split() {
  const left = Math.max(0, props.total - given.value);
  rows.push({ method: "bkash", amount: left, trx: "" });
}
function finish() {
  if (props.busy || over.value || (due.value > 0 && !props.phone)) return;
  emit("pay", rows.map((r) => ({ method: r.method, amount: Number(r.amount) || 0, trx: r.trx || null })));
}
</script>

<style scoped>
.total, .result { display: flex; align-items: baseline; justify-content: space-between; color: var(--text-secondary); }
.total strong { font-size: 2rem; color: var(--text-primary); }
.line { margin: 14px 0; padding: 14px; border: 1px solid var(--border); border-radius: var(--radius); }
.methods, .notes { display: flex; flex-wrap: wrap; gap: 6px; }
.methods button, .notes button { padding: 8px 13px; border: 1px solid var(--border-strong); border-radius: var(--radius); background: none; color: var(--text-primary); font-size: 0.85rem; font-weight: 500; }
.methods .on { border-color: var(--primary-color); background: rgb(var(--primary-rgb) / 0.16); color: var(--primary-fg); font-weight: 600; }
.notes { margin-top: 10px; }
.boxes { display: flex; align-items: flex-end; gap: 10px; margin-top: 12px; }
.boxes label { flex: 1; margin: 0; font-size: 0.8rem; color: var(--text-secondary); }
.boxes input { margin-top: 5px; font-size: 1.05rem; }
.drop { height: 38px; }
.result { margin-top: 14px; padding: 12px 14px; border-radius: var(--radius); background: rgb(var(--success-rgb) / 0.14); }
.result strong { font-size: 1.4rem; color: var(--text-primary); }
.result.due { background: rgb(var(--danger-rgb) / 0.14); }
.warn { margin: 10px 0 0; color: rgb(var(--danger-fg-rgb)); font-size: 0.85rem; }
</style>
