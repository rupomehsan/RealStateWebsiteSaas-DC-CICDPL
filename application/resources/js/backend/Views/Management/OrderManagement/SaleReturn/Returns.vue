<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Returns & refunds', 'রিটার্ন ও রিফান্ড')" :subtitle="say('Stock, cash and accounts follow by themselves.', 'স্টক, ক্যাশ ও হিসাব নিজে থেকেই ঠিক হয়ে যায়।')">
      <template #actions><button type="button" class="btn btn-light btn-sm" :disabled="!data.items.length" @click="file"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i> {{ say("Export", "এক্সপোর্ট") }}</button> <button v-if="can('order-return-create')" type="button" class="btn btn-primary btn-sm" @click="start"><i class="fa-solid fa-plus" aria-hidden="true"></i> {{ say("New return", "নতুন রিটার্ন") }}</button></template>
    </page-header>
    <list-card v-bind="list.bind" :placeholder="say('Order number, name or phone', 'অর্ডার নম্বর, নাম বা ফোন')" :empty="data.items.length ? '' : say('No returns yet', 'এখনো কোনো রিটার্ন নেই')" icon="fa-solid fa-rotate-left" v-on="list.on">
      <thead><tr><th class="col-index">#</th><th>{{ say("Order", "অর্ডার") }}</th><th>{{ say("Came back", "কী ফেরত এলো") }}</th><th class="num">{{ say("Money given back", "টাকা ফেরত") }}</th><th>{{ say("Time", "সময়") }}</th><th class="col-actions"></th></tr></thead>
      <tbody>
        <tr v-for="(r, n) in data.items" :key="r.id" :class="{ undone: r.undone }">
          <td class="col-index">{{ list.no(n) }}</td>
          <td><b>{{ r.order }}</b> <span v-if="r.undone" class="status-badge is-danger">{{ say("Taken back", "বাতিল") }}</span><small>{{ [r.customer, r.phone].filter(Boolean).join(" · ") }}</small></td>
          <td class="text-wrap"><div v-for="(g, i) in r.goods" :key="i">{{ g.quantity }} × {{ g.name }} <span v-if="g.damaged" class="status-badge is-warning">{{ say("Damaged", "নষ্ট") }}</span></div><template v-if="!r.goods.length">{{ say("Only money", "শুধু টাকা") }}</template><small>{{ r.note }}</small></td>
          <td class="num">{{ tk(r.amount) }}<small v-if="r.amount">{{ way(r.method) }}</small></td>
          <td>{{ clock(r.time) }}<small>{{ r.by }}</small></td>
          <td class="col-actions"><row-menu v-if="!r.undone && can('order-return-edit')" :items="[{ label: say('Take back', 'বাতিল করুন'), icon: 'fa-solid fa-rotate-left', danger: true, disabled: busy, run: () => undo(r) }]" /></td>
        </tr>
      </tbody>
    </list-card>

    <pos-dialog v-if="open" :title="order ? order.number : say('Which order?', 'কোন অর্ডার?')" wide @close="open = false">
      <template v-if="!order">
        <div class="iv-bar"><input v-model.trim="find" type="search" class="form-control grow" data-first :placeholder="say('Order number, name or phone', 'অর্ডার নম্বর, নাম বা ফোন')" @keydown.enter.prevent="search" /><button type="button" class="btn btn-primary" :disabled="find.length < 2" @click="search">{{ say("Find", "খুঁজুন") }}</button></div>
        <list-card v-if="found" plain><tbody>
          <tr v-for="o in found" :key="o.id"><td><b>{{ o.number }}</b><small>{{ clock(o.time) }}</small></td><td>{{ o.customer }}<small>{{ o.phone }}</small></td><td class="num">{{ tk(o.total) }}</td><td class="acts"><button type="button" class="btn btn-light btn-sm" @click="choose(o.id)">{{ say("Choose", "বাছুন") }}</button></td></tr>
          <tr v-if="!found.length"><td class="none">{{ say("No delivered order found", "ডেলিভারি হওয়া কোনো অর্ডার পাওয়া যায়নি") }}</td></tr>
        </tbody></list-card>
        <p class="hint mt-3 mb-0">{{ say("An order that was not delivered yet needs no return: change its status to Cancelled or Returned. For an exchange, take the old one back here and sell the new one at the counter.", "যে অর্ডার এখনো ডেলিভারি হয়নি, তার রিটার্ন লাগে না: স্ট্যাটাস Cancelled বা Returned করুন। বদল করতে চাইলে পুরোনোটা এখানে ফেরত নিন, নতুনটা POS-এ বিক্রি করুন।") }}</p>
      </template>
      <template v-else>
        <list-card class="mb-3">
            <thead><tr><th>{{ say("Product", "পণ্য") }}</th><th class="num">{{ say("Price", "দাম") }}</th><th>{{ say("How many came back", "কত পিস ফেরত এলো") }}</th><th>{{ say("Condition", "অবস্থা") }}</th></tr></thead>
            <tbody>
              <tr v-for="i in order.items" :key="i.id"><td>{{ i.name }}<small>{{ say("Can come back", "ফেরত আসতে পারে") }}: {{ i.left }}</small></td><td class="num">{{ tk(i.price) }}</td><td><input v-model.number="i.back" type="number" min="0" :max="i.left" step="1" class="form-control" :disabled="!i.left" :aria-label="i.name" @input="suggest" /></td><td><select v-model="i.condition" class="form-control" :disabled="!i.back" :aria-label="say('Condition', 'অবস্থা')"><option value="good">{{ say("Good, back into the stock", "ভালো, স্টকে ফিরবে") }}</option><option value="damaged">{{ say("Damaged", "নষ্ট") }}</option></select></td></tr>
            </tbody>
        </list-card>
        <div class="grid3">
          <label class="iv-lab">{{ say("Money given back (৳)", "কত টাকা ফেরত দিলেন (৳)") }}<input v-model.number="form.amount" type="number" min="0" :max="order.total - order.given" step="any" class="form-control" /></label>
          <label class="iv-lab">{{ say("How", "কীভাবে") }}<select v-model="form.method" class="form-control"><option v-for="m in ways" :key="m" :value="m">{{ way(m) }}</option></select></label>
          <label class="iv-lab">{{ say("Note (optional)", "নোট (না লিখলেও চলে)") }}<input v-model.trim="form.note" maxlength="500" class="form-control" /></label>
        </div>
        <p v-if="order.due" class="low mb-0">{{ say(`${tk(order.due)} of this order is not paid yet.`, `এই অর্ডারের ${tk(order.due)} এখনো বাকি।`) }}</p>
      </template>
      <template v-if="order" #footer><button type="button" class="btn btn-light" @click="order = null">{{ say("Another order", "অন্য অর্ডার") }}</button><button type="button" class="btn btn-primary" :disabled="busy || !ready" @click="save">{{ say("Save the return", "রিটার্ন সেভ করুন") }}</button></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import { useRoute } from "vue-router";
import { useList } from "../../../../shared/helpers/use_list.js";
import PosDialog from "../../Pos/PosDialog.vue";
import { clock } from "../../Pos/receipt.js";
import { can, download, get, nm, now, say, send, tk } from "../../AccountManagement/Books/books.js";

const WAYS = { cash: "Cash in hand", bkash: "bKash", nagad: "Nagad", rocket: "Rocket", bank: "Bank" };
const way = (m) => (m === "due" ? say("Taken off the due", "বাকি থেকে বাদ") : nm(WAYS[m]));
const list = useList((p) => get("/sale-returns", p));
const data = list.data;
const [open, find, found, order, busy] = [ref(false), ref(""), ref(null), ref(null), ref(false)];
const form = reactive({ amount: 0, method: "cash", note: "" });
async function file() {
  const rows = await list.everything().catch(() => null);
  rows && download(`returns-${now()}`, [[say("Time", "সময়"), say("Order", "অর্ডার"), say("Name", "নাম"), say("Phone", "ফোন"), say("Came back", "কী ফেরত এলো"), say("Money given back", "টাকা ফেরত"), say("How", "কীভাবে"), say("Note", "নোট"), say("State", "অবস্থা")], ...rows.map((r) => [clock(r.time), r.order, r.customer, r.phone, r.goods.map((g) => `${g.quantity} × ${g.name}`).join(", "), r.amount, r.amount ? way(r.method) : "", r.note, r.undone ? say("Taken back", "বাতিল") : ""])]);
}

const start = () => {
  Object.assign(form, { amount: 0, method: "cash", note: "" });
  [open.value, order.value, found.value, find.value] = [true, null, null, ""];
};
const search = async () => find.value.length > 1 && (found.value = await get("/sale-returns/find", { q: find.value }).catch(() => null));
async function choose(id) {
  const o = await get(`/sale-returns/order/${id}`).catch(() => null);
  if (!o) return;
  if (!o.delivered) return window.s_alert(say("Only a delivered order can be returned here.", "শুধু ডেলিভারি হওয়া অর্ডার এখানে ফেরত নেওয়া যায়।"), "warning");
  o.items.forEach((i) => Object.assign(i, { back: 0, condition: "good" }));
  order.value = o;
  form.method = o.due > 0 ? "due" : "cash";
}
const ways = computed(() => [...(order.value.due > 0 ? ["due"] : []), ...Object.keys(WAYS)]);
// what the buyer paid for these goods: with everything back, all of it
function suggest() {
  const { items, share, total, given, due } = order.value;
  const all = items.every((i) => i.back >= i.left);
  const value = all ? total - given : Math.min(total - given, Math.round(items.reduce((n, i) => n + (i.back || 0) * i.price, 0) * share));
  form.amount = form.method === "due" ? Math.min(due, value) : value;
}
const ready = computed(() => form.amount > 0 || order.value.items.some((i) => i.back > 0));
async function save() {
  if (busy.value || !ready.value) return;
  busy.value = true;
  try {
    await send("/sale-returns", { ...form, amount: form.amount || 0, order_id: order.value.id, items: order.value.items.filter((i) => i.back > 0).map((i) => ({ id: i.id, quantity: i.back, condition: i.condition })) });
    open.value = false;
    window.s_alert(say("The return is saved", "রিটার্ন সেভ হয়েছে"));
    await list.load();
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
async function undo(r) {
  if (!(await window.s_confirm(say("Take this return back? Goods, money and status go back to how they were.", "এই রিটার্ন বাতিল করবেন? মাল, টাকা ও স্ট্যাটাস আগের মতো হয়ে যাবে।"), say("Take back", "বাতিল করুন")))) return;
  busy.value = true;
  await send(`/sale-returns/${r.id}/undo`).then(list.again).catch(() => {});
  busy.value = false;
}
// from the page of an order
const asked = Number(useRoute().query.order);
if (asked && can("order-return-create")) {
  start();
  choose(asked);
}
</script>
