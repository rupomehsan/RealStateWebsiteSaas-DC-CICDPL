<template>
  <form v-if="info" class="op" @submit.prevent="save">
    <section class="box">
      <h2>{{ info.opened_at ? say("Correct the opening amounts", "শুরুর হিসাব ঠিক করুন") : say("Start your accounts", "হিসাব শুরু করুন") }}</h2>
      <p class="hint">{{ info.opened_at ? say(`Started on ${day(info.opened_at)}. Change only what was wrong that day, not what you have today.`, `${day(info.opened_at)} তারিখে শুরু হয়েছে। ওই দিনের কোনো সংখ্যা ভুল থাকলে শুধু সেটা ঠিক করুন, আজকের টাকা এখানে লিখবেন না।`) : say("You do this once. The accounts start the moment you press the button; what was sold before is not counted again.", "এটা একবারই করতে হয়। বাটন চাপার মুহূর্ত থেকে হিসাব শুরু হবে, আগের বিক্রি আর ধরা হবে না।") }}</p>

      <h3>{{ say("Money you have now", "এখন আপনার কাছে কত টাকা আছে") }}</h3>
      <div class="grid3"><label v-for="m in info.money" :key="m.key" class="iv-lab">{{ nm(m.name) }} (৳)<input v-model.number="form.money[m.key]" type="number" step="any" class="form-control" placeholder="0" /></label></div>

      <h3>{{ say("Spent on the shop itself", "দোকান সাজানোর খরচ") }}</h3>
      <div class="grid3">
        <label class="iv-lab">{{ nm("Decoration and furniture") }} (৳)<input v-model.number="form.decoration" type="number" min="0" step="any" class="form-control" placeholder="0" /></label>
        <label v-if="!info.opened_at" class="iv-lab">{{ say("How many years will it last?", "কত বছর টিকবে?") }}<input v-model.number="form.years" type="number" min="1" max="50" class="form-control" /></label>
      </div>

      <h3>{{ say("To get and to pay from before", "আগের পাওনা ও দেনা") }}</h3>
      <div class="grid3">
        <label class="iv-lab">{{ nm("Courier receivable") }} (৳)<input v-model.number="form.courier" type="number" min="0" step="any" class="form-control" placeholder="0" /></label>
        <label class="iv-lab">{{ say("Loans you have to pay back", "ধার বা লোন শোধ করতে হবে") }} (৳)<input v-model.number="form.loan" type="number" min="0" step="any" class="form-control" placeholder="0" /></label>
      </div>
      <template v-if="info.suppliers.length">
        <p class="hint">{{ say("What you still owe each supplier:", "কোন সাপ্লায়ারকে কত টাকা বাকি:") }}</p>
        <div class="grid3"><label v-for="s in info.suppliers" :key="s.id" class="iv-lab">{{ s.name }} (৳)<input v-model.number="s.amount" type="number" min="0" step="any" class="form-control" placeholder="0" /></label></div>
      </template>

      <template v-if="!info.opened_at">
        <h3>{{ say("Costs of every month", "প্রতি মাসের খরচ") }}</h3>
        <p class="hint">{{ say("You are reminded of them every month and write them down with one press.", "প্রতি মাসে মনে করিয়ে দেওয়া হবে, এক চাপে লেখা হয়ে যাবে।") }}</p>
        <div class="grid3"><label v-for="[key, name] in COSTS" :key="key" class="iv-lab">{{ nm(name) }} (৳)<input v-model.number="form.costs[key]" type="number" min="0" step="any" class="form-control" placeholder="0" /></label></div>
      </template>
    </section>

    <section class="box">
      <h2>{{ say("This the shop knows itself", "এগুলো সিস্টেম নিজেই জানে") }}</h2>
      <p class="total"><span>{{ say("Goods in stock, at buying price", "স্টকের মাল, কেনা দামে") }}</span><b>{{ tk(info.stock) }}</b></p>
      <p v-if="info.customers" class="total"><span>{{ say("Dues of counter sales", "দোকানে বিক্রির বাকি") }}</span><b>{{ tk(info.customers) }}</b></p>
      <p v-if="info.advance" class="total"><span>{{ say("Paid for goods that are still on the way", "যে মাল এখনো আসেনি তার আগাম টাকা") }}</span><b>{{ tk(info.advance) }}</b></p>
      <p v-if="info.without_cost" class="low mt-3 mb-0">{{ say(`${info.without_cost} products with stock have no buying price and are counted as 0. Better fill that in first.`, `স্টকে থাকা ${info.without_cost}টি পণ্যে কেনা দাম লেখা নেই, তাই ০ ধরা হচ্ছে। আগে দামগুলো লিখে নিলে ভালো।`) }} <router-link :to="{ name: 'AllProductStock' }">{{ say("See the products", "পণ্যগুলো দেখুন") }}</router-link></p>
    </section>
    <button type="submit" class="btn btn-primary" :disabled="busy">{{ info.opened_at ? say("Save", "সেভ করুন") : say("Start the accounts", "হিসাব শুরু করুন") }}</button>
  </form>
</template>

<script setup>
import { reactive, ref } from "vue";
import { day, get, nm, say, send, tk } from "./books.js";

const emit = defineEmits(["done"]);
const COSTS = [["rent", "Shop rent"], ["staff", "Staff salary"], ["power", "Electricity"], ["net", "Internet"], ["ads", "Advertising"], ["owner_salary", "Owner's salary"]];
const info = ref(null);
const busy = ref(false);
const form = reactive({ money: {}, decoration: "", years: 5, courier: "", loan: "", costs: {} });

get("opening").then((data) => {
  const { suppliers = [], ...typed } = data.typed || {};
  Object.assign(form, typed, { money: { ...(typed.money || {}) } });
  if (data.typed) data.suppliers.forEach((s) => (s.amount = suppliers.find((x) => x.id === s.id)?.amount ?? ""));
  info.value = data;
}).catch(() => {});

async function save() {
  if (busy.value) return;
  if (!info.value.opened_at && !(await window.s_confirm(say("Start the accounts with these amounts?", "এই সংখ্যাগুলো দিয়ে হিসাব শুরু করবেন?"), say("Yes, start", "হ্যাঁ, শুরু করুন")))) return;
  busy.value = true;
  try {
    const { costs, ...rest } = form;
    const data = { ...rest, suppliers: info.value.suppliers.filter((s) => s.amount > 0).map(({ id, amount }) => ({ id, amount })), costs: Object.entries(costs).filter(([, amount]) => amount > 0).map(([key, amount]) => ({ key, amount })) };
    const home = await send("opening", data);
    window.s_alert(say("Saved", "সেভ হয়েছে"));
    emit("done", home);
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
h3 { margin: 18px 0 10px; font-size: 0.92rem; font-weight: 600; color: var(--text-primary); }
.total { margin: 8px 0; }
</style>
