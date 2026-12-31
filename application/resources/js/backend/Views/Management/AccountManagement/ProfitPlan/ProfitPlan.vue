<template>
  <div class="iv pp" translate="no">
    <div class="pp-top">
      <div>
        <h1>{{ say("Profit calculator", "লাভের হিসাব") }}</h1>
        <p>{{ say("Type your own numbers. The result changes while you type.", "নিজের দোকানের সংখ্যা বসান। লিখতে লিখতেই ফল বদলাবে।") }}</p>
      </div>
      <div class="pp-acts">
        <button v-if="can('product-stock-view')" type="button" class="btn btn-light" :disabled="busy" @click="from_shop"><i class="fa-solid fa-boxes-stacked me-2" aria-hidden="true"></i>{{ say("Take products from my shop", "আমার দোকানের পণ্য আনুন") }}</button>
        <button type="button" class="btn btn-light" :disabled="busy" @click="example">{{ say("See an example", "উদাহরণ দেখুন") }}</button>
        <button v-if="can('expense-create')" type="button" class="btn btn-primary" :disabled="busy || !dirty" @click="save">{{ dirty ? say("Save", "সেভ করুন") : say("Saved", "সেভ আছে") }}</button>
      </div>
    </div>

    <div class="pp-grid">
      <div>
        <section class="card">
          <div class="card-body">
            <h2><b>1</b>{{ say("Money spent once on the shop", "দোকান সাজাতে একবারের খরচ") }}</h2>
            <p>{{ say("Decoration, furniture, computer. Not the goods: they come in step 3.", "ডেকোরেশন, ফার্নিচার, কম্পিউটার। মালের দাম এখানে নয়, সেটা ৩ নম্বরে।") }}</p>
            <money-rows :rows="plan.setup" :say="say" :hint="say('Decoration', 'ডেকোরেশন')" />
            <label class="pp-line"><span>{{ say("How many years will it last?", "কত বছর টিকবে?") }}</span><input v-model.number="plan.years" type="number" min="1" max="50" class="form-control" /></label>
          </div>
        </section>

        <section class="card">
          <div class="card-body">
            <h2><b>2</b>{{ say("Costs of every month", "প্রতি মাসের খরচ") }}</h2>
            <p>{{ say("What you pay even when nothing is sold.", "বিক্রি না হলেও যে খরচ দিতেই হয়।") }}</p>
            <button v-if="can('account-transaction-view')" type="button" class="btn btn-sm btn-light mb-3" :disabled="busy" @click="from_books">{{ say("Take the costs from my accounts", "আমার হিসাব থেকে খরচ আনুন") }}</button>
            <money-rows :rows="plan.monthly" :say="say" :hint="say('Name of the cost', 'খরচের নাম')" />
          </div>
        </section>

        <section class="card">
          <div class="card-body">
            <h2><b>3</b>{{ say("Your products", "আপনার পণ্য") }}</h2>
            <p>{{ say("One line for every kind. Leave the selling price empty to use the advised price.", "প্রতি ধরনের জন্য এক লাইন। বিক্রির দাম খালি রাখলে পরামর্শের দাম ধরা হবে।") }}</p>
            <div class="pp-scroll">
              <table class="table pp-in">
                <thead><tr><th>{{ say("Product", "পণ্য") }}</th><th>{{ say("Pieces in stock", "স্টকে কত পিস") }}</th><th>{{ say("Buying price", "কেনা দাম") }}</th><th>{{ say("Selling price", "বিক্রির দাম") }}</th><th>{{ say("Sold a month", "মাসে কত বিক্রি") }}</th><th></th></tr></thead>
                <tbody>
                  <tr v-for="(p, i) in plan.products" :key="i">
                    <td :data-label="say('Product', 'পণ্য')"><input v-model="p.name" class="form-control" maxlength="150" :aria-label="say('Product', 'পণ্য')" :placeholder="say('Name', 'নাম')" /></td>
                    <td :data-label="say('Pieces in stock', 'স্টকে কত পিস')"><input v-model.number="p.stock" type="number" min="0" class="form-control" :aria-label="say('Pieces in stock', 'স্টকে কত পিস')" /></td>
                    <td :data-label="say('Buying price', 'কেনা দাম')"><input v-model.number="p.cost" type="number" min="0" class="form-control" :aria-label="say('Buying price', 'কেনা দাম')" /></td>
                    <td :data-label="say('Selling price', 'বিক্রির দাম')"><input v-model.number="p.price" type="number" min="0" class="form-control" :aria-label="say('Selling price', 'বিক্রির দাম')" :placeholder="advised(p)" /></td>
                    <td :data-label="say('Sold a month', 'মাসে কত বিক্রি')"><input v-model.number="p.sold" type="number" min="0" class="form-control" :aria-label="say('Sold a month', 'মাসে কত বিক্রি')" /></td>
                    <td><button type="button" class="pp-x" :aria-label="say('Remove', 'বাদ দিন')" @click="plan.products.splice(i, 1)"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></td>
                  </tr>
                </tbody>
              </table>
            </div>
            <button v-if="plan.products.length < 60" type="button" class="btn btn-sm btn-light" @click="plan.products.push(blank())">+ {{ say("Add a product", "পণ্য যোগ করুন") }}</button>
          </div>
        </section>

        <section class="card">
          <div class="card-body">
            <h2><b>4</b>{{ say("Small costs and your wish", "টুকটাক খরচ আর আপনার চাওয়া") }}</h2>
            <label class="pp-line"><span>{{ say("Packaging and other cost of one piece", "প্রতি পিসে প্যাকেট ও টুকটাক খরচ") }}</span><input v-model.number="plan.extra" type="number" min="0" class="form-control" /></label>
            <label class="pp-line"><span>{{ say("Profit you want in a month", "মাসে কত লাভ চান") }}</span><input v-model.number="plan.target" type="number" min="0" class="form-control" /></label>
          </div>
        </section>
      </div>

      <aside class="card pp-result">
        <div class="card-body">
          <template v-if="r.ready">
            <div class="pp-big" :class="r.profit < -0.5 ? 'bad' : 'good'" aria-live="polite">
              <span>{{ r.profit < -0.5 ? say("You lose every month", "প্রতি মাসে লোকসান") : say("You earn every month", "প্রতি মাসে আসল লাভ") }}</span>
              <strong>{{ tk(Math.abs(r.profit)) }}</strong>
            </div>
            <label class="pp-cut">
              <span>{{ say("Discount on everything", "সব পণ্যে ছাড়") }}<b>{{ plan.discount || 0 }}%</b></span>
              <input v-model.number="plan.discount" type="range" min="0" max="50" step="1" />
            </label>
            <dl>
              <div><dt>{{ say("Sales of the month", "মাসের মোট বিক্রি") }}</dt><dd>{{ tk(r.sales) }}</dd></div>
              <div><dt>{{ say("Pieces to sell for no loss", "লোকসান এড়াতে বেচতে হবে") }}</dt><dd>{{ r.even === null ? say("Not possible", "সম্ভব নয়") : pcs(r.even) }}</dd></div>
              <div><dt>{{ say("You sell now", "এখন বেচেন") }}</dt><dd>{{ pcs(r.pieces) }}</dd></div>
              <div><dt>{{ say("Biggest safe discount", "সবচেয়ে বেশি কত ছাড় দেওয়া যায়") }}</dt><dd>{{ Math.floor(r.limit) }}%</dd></div>
              <div><dt>{{ say("Cash left over in a month", "মাসে হাতে বাড়তি নগদ") }}</dt><dd>{{ tk(r.cash) }}</dd></div>
              <div v-if="r.setup"><dt>{{ say("Shop money comes back in", "দোকান সাজানোর টাকা উঠবে") }}</dt><dd>{{ r.payback ? months(r.payback) : say("Not at this rate", "এভাবে উঠবে না") }}</dd></div>
              <div><dt>{{ say("Money put in so far", "মোট বিনিয়োগ") }}</dt><dd>{{ tk(r.invested) }}</dd></div>
            </dl>
          </template>
          <p v-if="r.missing.length" class="pp-miss">{{ word({ id: "no_cost", names: r.missing.join(", ") }) }}</p>
          <p v-if="!r.ready" class="pp-wait">{{ say("Fill in at least one product with its buying price and how many you sell a month. The result shows here.", "অন্তত একটা পণ্যের কেনা দাম আর মাসে কত বিক্রি হয় লিখুন। ফল এখানে দেখাবে।") }}</p>
        </div>
      </aside>
    </div>

    <template v-if="r.ready">
      <h2 class="pp-h">{{ say("What you should do", "আপনার কী করা উচিত") }}</h2>
      <ul class="pp-tips">
        <li v-for="tip in tips" :key="tip.id" :class="tip.tone"><i :class="ICON[tip.tone]" aria-hidden="true"></i><span>{{ word(tip) }}</span></li>
      </ul>

      <h2 class="pp-h">{{ say("Price of every product", "কোন পণ্য কত দামে") }}</h2>
      <p class="pp-note">{{ say("Below the \"no loss\" price every piece costs you money.", "\"লোকসান নেই\" দামের নিচে বেচলে প্রতি পিসেই লোকসান।") }}</p>
      <list-card>
          <thead><tr><th>{{ say("Product", "পণ্য") }}</th><th class="num">{{ say("Buying price", "কেনা দাম") }}</th><th class="num">{{ say("No loss", "লোকসান নেই") }}</th><th class="num">{{ say("Advised price", "পরামর্শের দাম") }}</th><th class="num">{{ plan.discount ? say("You get after discount", "ছাড়ের পর পান") : say("You sell for", "আপনি বেচেন") }}</th><th class="num">{{ say("Real profit a piece", "প্রতি পিসে আসল লাভ") }}</th><th class="num">{{ say("Profit on buying price", "কেনা দামের ওপর লাভ") }}</th><th class="num">{{ say("Profit on selling price", "বিক্রির দামের ওপর লাভ") }}</th></tr></thead>
          <tbody>
            <tr v-for="p in r.products" :key="p.key">
              <td><b>{{ p.name || "—" }}</b></td><td class="num">{{ tk(p.cost) }}</td><td class="num">{{ tk(p.floor) }}</td><td class="num">{{ tk(p.advised) }}</td><td class="num">{{ tk(p.price) }}</td>
              <td class="num" :class="tone(p.real)">{{ tk(p.real) }}</td><td class="num">{{ Math.round(p.markup) }}%</td><td class="num">{{ Math.round(p.margin) }}%</td>
            </tr>
          </tbody>
        </list-card>

      <div class="pp-two">
        <div>
          <h2 class="pp-h">{{ say("If you give a discount", "ছাড় দিলে কী হয়") }}</h2>
          <p class="pp-note">{{ say("The same number of pieces, a discount on everything.", "বিক্রি একই থাকলে, সব পণ্যে ছাড়।") }}</p>
          <list-card>
              <thead><tr><th>{{ say("Discount", "ছাড়") }}</th><th class="num">{{ say("Profit of the month", "মাসের লাভ") }}</th><th class="num">{{ say("Sell for no loss", "লোকসান এড়াতে") }}</th><th class="num">{{ say("Sell for the same profit", "আগের লাভ রাখতে") }}</th></tr></thead>
              <tbody>
                <tr v-for="d in r.discounts" :key="d.d"><td><b>{{ d.d }}%</b></td><td class="num" :class="tone(d.profit)">{{ tk(d.profit) }}</td><td class="num">{{ d.even === null ? "—" : pcs(d.even) }}</td><td class="num">{{ d.same === null ? "—" : pcs(d.same) }}</td></tr>
              </tbody>
            </list-card>
        </div>
        <div>
          <h2 class="pp-h">{{ say("If you sell more or less", "বিক্রি বাড়লে বা কমলে") }}</h2>
          <p class="pp-note">{{ say("At today's prices and discount.", "এখনকার দাম ও ছাড়ে।") }}</p>
          <list-card>
              <thead><tr><th>{{ say("Pieces a month", "মাসে কত পিস") }}</th><th></th><th class="num">{{ say("Profit of the month", "মাসের লাভ") }}</th></tr></thead>
              <tbody>
                <tr v-for="s in r.speeds" :key="s.s" :class="{ 'pp-now': s.s === 100 }"><td><b>{{ s.pieces }}</b><small v-if="s.s === 100">{{ say("now", "এখন") }}</small></td><td class="pp-bar"><i :class="s.profit < -0.5 ? 'bad' : 'good'" :style="{ width: bar(s.profit) }"></i></td><td class="num" :class="tone(s.profit)">{{ tk(s.profit) }}</td></tr>
              </tbody>
            </list-card>
        </div>
        <div>
          <h2 class="pp-h">{{ say("What percent profit is enough", "কত % লাভে বেচলে কী হয়") }}</h2>
          <p class="pp-note">{{ say("If every product had this percent on top of its buying price.", "সব পণ্যে কেনা দামের ওপর এই % রাখলে।") }}</p>
          <list-card>
              <thead><tr><th>{{ say("On buying price", "কেনা দামের ওপর") }}</th><th class="num">{{ say("Average price", "গড় দাম") }}</th><th class="num">{{ say("Profit of the month", "মাসের লাভ") }}</th><th class="num">{{ say("Sell for no loss", "লোকসান এড়াতে") }}</th></tr></thead>
              <tbody>
                <tr v-for="m in r.markups" :key="m.m"><td><b>{{ m.m }}%</b></td><td class="num">{{ tk(m.price) }}</td><td class="num" :class="tone(m.profit)">{{ tk(m.profit) }}</td><td class="num">{{ m.even === null ? "—" : pcs(m.even) }}</td></tr>
              </tbody>
            </list-card>
        </div>
        <div>
          <h2 class="pp-h">{{ say("Where the money of a month goes", "এক মাসের বিক্রির টাকা কোথায় যায়") }}</h2>
          <p class="pp-note">{{ say("Keep the first line apart. It buys your next goods.", "প্রথম লাইনের টাকা আলাদা রাখুন, এটা দিয়ে আবার মাল কিনবেন।") }}</p>
          <list-card>
              <tbody>
                <tr><td>{{ say("To buy goods again", "আবার মাল কেনার টাকা") }}</td><td class="num">{{ tk(r.goods_sold) }}</td></tr>
                <tr><td>{{ say("Packaging", "প্যাকেট ও টুকটাক") }}</td><td class="num">{{ tk(r.extra_sold) }}</td></tr>
                <tr><td>{{ say("Costs of the month", "মাসের খরচ") }}</td><td class="num">{{ tk(r.cash_cost) }}</td></tr>
                <tr><td>{{ say("Wear of the shop (put it aside)", "দোকান সাজানোর ক্ষয় (জমিয়ে রাখুন)") }}</td><td class="num">{{ tk(r.wear) }}</td></tr>
                <tr><td><b>{{ say("Real profit", "আসল লাভ") }}</b></td><td class="num" :class="tone(r.profit)">{{ tk(r.profit) }}</td></tr>
                <tr class="pp-now"><td><b>{{ say("Sales of the month", "মাসের মোট বিক্রি") }}</b></td><td class="num"><b>{{ tk(r.sales) }}</b></td></tr>
              </tbody>
            </list-card>
        </div>
      </div>

      <template v-if="r.stock">
        <h2 class="pp-h">{{ say("When all your stock is sold", "স্টকের সব মাল বিক্রি হলে") }}</h2>
        <div class="iv-sums">
          <div>{{ say("Time it takes", "সময় লাগবে") }}<strong>{{ months(r.all.months) }}</strong></div>
          <div>{{ say("Sales", "মোট বিক্রি") }}<strong>{{ tk(r.all.sales) }}</strong></div>
          <div>{{ say("To buy the goods again", "আবার মাল কিনতে") }}<strong>{{ tk(r.all.goods) }}</strong></div>
          <div>{{ say("Costs and packaging", "খরচ ও প্যাকেট") }}<strong>{{ tk(r.all.cost + r.all.extra) }}</strong></div>
          <div :class="{ good: r.all.left > 0 }">{{ say("Cash left over", "হাতে বাড়তি নগদ") }}<strong :class="{ out: r.all.left < 0 }">{{ tk(r.all.left) }}</strong></div>
        </div>
      </template>

      <details class="card">
        <summary>{{ say("How it is calculated, with your numbers", "কোন সূত্রে হিসাব হলো, আপনার সংখ্যা দিয়ে") }}</summary>
        <div class="pp-scroll">
          <table class="table">
            <tbody>
              <tr v-for="f in formulas" :key="f[0]"><td><b>{{ f[0] }}</b></td><td>{{ f[1] }}</td><td>{{ f[2] }}</td></tr>
            </tbody>
          </table>
        </div>
      </details>
    </template>
  </div>
</template>

<script setup>
import axios from "axios";
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from "vue";
import { onBeforeRouteLeave } from "vue-router";
import { auth_store } from "../../../../GlobalStore/auth_store";
import { locale } from "../../../../plugins/i18n";
import MoneyRows from "./MoneyRows.vue";
import { nm } from "../Books/books.js";
import { advise, calculate } from "./plan.js";
import "../../InventoryManagement/Stock/inventory.css";

// this page is written in both languages itself (its sentences are built around numbers), so the panel's translator skips it
const say = (en, bn) => (locale.value === "bn" ? bn : en);
const can = (slug) => auth_store().has_permission(slug);
const whole = (v) => Math.round(Math.abs(v)).toLocaleString("en-IN");
const tk = (v) => `${v < -0.5 ? "−" : ""}৳${whole(v)}`;
const pcs = (v) => `${Number(v).toLocaleString("en-IN")} ${say("pcs", "পিস")}`;
const months = (v) => { const m = Math.max(0.1, Math.round(v * 10) / 10); return `${m.toLocaleString("en-IN")} ${say(m === 1 ? "month" : "months", "মাস")}`; };
const tone = (v) => (v < -0.5 ? "out" : "plus");
const ICON = { bad: "fa-solid fa-circle-xmark", warn: "fa-solid fa-triangle-exclamation", good: "fa-solid fa-circle-check", info: "fa-regular fa-lightbulb" };

const blank = () => ({ name: "", stock: "", cost: "", price: "", sold: "" });
const COSTS = [["rent", "Shop rent", "দোকান ভাড়া"], ["staff", "Staff", "স্টাফ"], ["power", "Electricity", "বিদ্যুৎ বিল"], ["net", "Internet", "ইন্টারনেট"], ["ads", "Advertising", "বিজ্ঞাপন"], ["pay", "My own salary", "নিজের বেতন"]];
const costs = (amounts = {}) => COSTS.map(([key, en, bn]) => ({ key, name: say(en, bn), amount: amounts[key] ?? "" }));
const fresh = () => ({ setup: [{ name: say("Decoration", "ডেকোরেশন"), amount: "" }], years: 5, monthly: costs(), products: [blank()], extra: "", target: "", discount: 0 });

const plan = reactive(fresh());
const r = computed(() => calculate(plan));
const tips = computed(() => advise(plan, r.value));
// the same order as the lines with a buying price
const advised = (p) => { const row = r.value.products[plan.products.filter((x) => Number(x.cost) > 0).indexOf(p)]; return row && r.value.ready ? String(row.advised) : ""; };
const top = computed(() => Math.max(1, ...r.value.speeds.map((s) => Math.abs(s.profit))));
const bar = (v) => `${Math.max(1, (Math.abs(v) / top.value) * 100)}%`;

/* ───────────── keep ───────────── */
const kept = ref("");
const busy = ref(true);
const text = () => JSON.stringify(plan);
const dirty = computed(() => kept.value !== text());
const put = (data) => Object.assign(plan, fresh(), JSON.parse(JSON.stringify(data)));
kept.value = text();

const wrong = (error) => window.s_alert(error.response?.data?.message || say("Something went wrong. Please try again.", "সমস্যা হয়েছে। আবার চেষ্টা করুন।"), "error");
axios.get("profit-plan", { noCache: true }).then(({ data }) => {
  if (data.data.plan) put(data.data.plan);
  kept.value = text();
}).catch(wrong).finally(() => (busy.value = false));

async function save() {
  busy.value = true;
  const sent = text();
  try {
    // an emptied number field gives "", which the server takes as "not filled in"
    await axios.post("profit-plan", JSON.parse(sent));
    kept.value = sent;
    window.s_alert(say("Your numbers are saved", "আপনার হিসাব সেভ হয়েছে"));
  } catch (error) {
    wrong(error);
  } finally {
    busy.value = false;
  }
}

const filled = () => plan.products.some((p) => p.name || p.cost);
const sure = async () => !filled() || (await window.s_confirm(say("Replace the products you typed?", "আপনার লেখা পণ্যগুলো বদলে যাবে। ঠিক আছে?"), say("Yes, replace", "হ্যাঁ, বদলান"), "question"));

async function from_books() {
  busy.value = true;
  try {
    const { costs: spent } = (await axios.get("profit-plan/from-books", { noCache: true })).data.data;
    if (!spent.length) return window.s_alert(say("No costs are written down in the accounts yet", "হিসাবে এখনো কোনো খরচ লেখা হয়নি"), "warning");
    // the ready lines keep their place; the accounts call two of them by another key
    const amounts = Object.fromEntries(spent.map((c) => [c.key === "owner_salary" ? "pay" : c.key, c.amount]));
    const known = costs(amounts);
    plan.monthly = [...known, ...spent.filter((c) => !known.some((k) => k.key === (c.key === "owner_salary" ? "pay" : c.key))).map((c) => ({ key: "", name: nm(c.name), amount: c.amount }))];
    window.s_alert(say("The costs of your accounts are filled in", "হিসাবের খরচগুলো বসানো হয়েছে"));
  } catch (error) {
    wrong(error);
  } finally {
    busy.value = false;
  }
}

async function from_shop() {
  if (!(await sure())) return;
  busy.value = true;
  try {
    const { products, without_cost } = (await axios.get("profit-plan/from-shop", { noCache: true })).data.data;
    if (!products.length) return window.s_alert(say("There are no products with stock yet", "স্টকে এখনো কোনো পণ্য নেই"), "warning");
    plan.products = products.map((p) => ({ ...p, name: p.name || say("No category", "ক্যাটাগরি ছাড়া"), cost: p.cost ?? "", price: p.price ?? "" }));
    window.s_alert(without_cost ? say(`${without_cost} products have no buying price yet. Check the prices.`, `${without_cost}টি পণ্যে কেনা দাম লেখা নেই। দামগুলো দেখে নিন।`) : say("One line for every category. Sales are of the last 30 days.", "প্রতি ক্যাটাগরির জন্য এক লাইন। বিক্রি গত ৩০ দিনের।"), without_cost ? "warning" : "success");
  } catch (error) {
    wrong(error);
  } finally {
    busy.value = false;
  }
}

async function example() {
  if (!(await sure())) return;
  const goods = [["Normal", "সাধারণ", 1500, 2700, 63, 13], ["Saudi", "সৌদি", 2000, 3200, 62, 12], ["Karchupi", "কারচুপি", 2100, 3300, 62, 12], ["Saudi-Bangla", "সৌদি-বাংলা", 2500, 3700, 63, 13]];
  put({
    setup: [{ name: say("Decoration", "ডেকোরেশন"), amount: 400000 }], years: 5, monthly: costs({ rent: 9000, staff: 12000, power: 4000, net: 500 }), extra: 90, target: 20000, discount: 0,
    products: goods.map(([en, bn, cost, price, stock, sold]) => ({ name: say(`${en} abaya`, `${bn} আবায়া`), cost, price, stock, sold })),
  });
}

/* leaving with unsaved numbers */
const leaving = (event) => { if (dirty.value && filled()) event.preventDefault(); };
onMounted(() => window.addEventListener("beforeunload", leaving));
onBeforeUnmount(() => window.removeEventListener("beforeunload", leaving));
onBeforeRouteLeave(async () => !dirty.value || !filled() || !can("expense-create") || Boolean(await window.s_confirm(say("Leave without saving?", "সেভ না করে বের হবেন?"), say("Yes, leave", "হ্যাঁ, বের হব"))));
// the ready-made names follow the language, a name somebody typed stays
watch(locale, () => {
  const clean = !dirty.value;
  const names = [...COSTS.map(([, en, bn]) => [en, bn]), ["Decoration", "ডেকোরেশন"]];
  for (const row of [...plan.monthly, ...plan.setup]) {
    const pair = names.find((words) => words.includes(row.name));
    if (pair) row.name = say(...pair);
  }
  if (clean) kept.value = text();
});
watch(() => plan.discount, (v) => { if (v === "") plan.discount = 0; });

/* ───────────── words ───────────── */
function word(a) {
  const amount = tk(a.amount || 0);
  switch (a.id) {
    case "each_loses": return say(`You lose ${amount} on an average piece before rent and staff. Selling more makes it worse: raise the price or lower the discount.`, `ভাড়া-বেতন ধরার আগেই গড়ে প্রতি পিসে ${amount} লোকসান। বেশি বেচলে লোকসান আরও বাড়বে। দাম বাড়ান বা ছাড় কমান।`);
    case "no_cost": return say(`Left out of these sums, because the buying price is empty: ${a.names}. Fill it in at step 3.`, `কেনা দাম লেখা নেই বলে এগুলো হিসাবে ধরা হয়নি: ${a.names}। ৩ নম্বর ধাপে কেনা দাম লিখুন।`);
    case "loss": return say(`You lose ${amount} a month. Sell ${a.more} more pieces a month, or get ৳${whole(a.raise)} more for every piece, or cut your costs by that much.`, `মাসে ${amount} লোকসান। মাসে আরও ${a.more} পিস বেচুন, অথবা প্রতি পিসে দাম ৳${whole(a.raise)} বাড়ান, অথবা খরচ ততটা কমান।`);
    case "discount_over": return say(`Your discount is too big. Up to ${Math.floor(a.limit)}% on everything keeps you out of loss.`, `ছাড় বেশি হয়ে গেছে। সব পণ্যে সর্বোচ্চ ${Math.floor(a.limit)}% পর্যন্ত দিলে লোকসান হবে না।`);
    case "under_floor": return say(`Sold below the "no loss" price: ${a.names || a.count}. Raise the price, or buy it cheaper.`, `"লোকসান নেই" দামের নিচে বিক্রি হচ্ছে: ${a.names || a.count}। দাম বাড়ান, নয়তো কম দামে কিনুন।`);
    case "slow_stock": return say(`Your stock lasts ${months(a.months)}. Much money is lying on the shelf: buy less now, and clear what does not move.`, `স্টকের মাল শেষ হতে ${months(a.months)} লাগবে। অনেক টাকা আটকে আছে। এখন কম কিনুন, যা চলে না তা ছেড়ে দিন।`);
    case "low_stock": return say(`Your stock lasts only ${months(a.months)}. Buy the goods that sell well soon.`, `স্টকের মাল মাত্র ${months(a.months)} চলবে। যেগুলো ভালো চলে সেগুলো তাড়াতাড়ি আনুন।`);
    case "no_ads": return say("There is no advertising in your costs. If you spend on it, write it down: the profit gets smaller.", "খরচে বিজ্ঞাপন ধরা নেই। বিজ্ঞাপন দিলে সেটা লিখুন, লাভ তখন কমবে।");
    case "no_pay": return say("Your own salary is not in the costs. Write down what you take home every month.", "খরচে আপনার নিজের বেতন ধরা নেই। মাসে নিজের জন্য যা নেন সেটা লিখুন।");
    case "thin": return say(`You earn, but only ${amount} a month. One bad month can turn it into a loss.`, `লাভ আছে, তবে মাসে মাত্র ${amount}। এক মাস খারাপ গেলেই লোকসান হতে পারে।`);
    case "healthy": return say(`Your shop is doing well: ${amount} real profit a month.`, `দোকান ভালো অবস্থায় আছে: মাসে ${amount} আসল লাভ।`);
    case "payback": return say(`The money spent on the shop comes back in ${months(a.months)}, if you take nothing out of the profit.`, `লাভের টাকা না তুললে দোকান সাজানোর টাকা উঠতে ${months(a.months)} লাগবে।`);
    case "restock": return say(`Put ${amount} of every month's sales aside to buy goods again. It is not profit.`, `প্রতি মাসের বিক্রি থেকে ${amount} আলাদা রাখুন, আবার মাল কেনার জন্য। এটা লাভ নয়।`);
    case "reserve": return say(`Keep ${amount} in reserve: three months of costs, for a bad time.`, `${amount} জমা রাখুন: তিন মাসের খরচ, খারাপ সময়ের জন্য।`);
    case "ads_rule": return say(`Every ৳1,000 of advertising must bring at least ${a.pieces} more sold, or it costs you money.`, `প্রতি ৳1,000 বিজ্ঞাপনে অন্তত ${a.pieces} পিস বেশি বিক্রি হতে হবে, নইলে লোকসান।`);
    default: return "";
  }
}

const formulas = computed(() => {
  const x = r.value;
  const p = x.products.find((i) => i.sold) || x.products[0];
  const name = p.name ? ` (${p.name})` : "";
  return [
    [say("Real cost of a month", "মাসের আসল খরচ"), say("costs of the month + shop money ÷ months it lasts", "মাসের খরচ + দোকান সাজানোর টাকা ÷ যত মাস টিকবে"), `${tk(x.cash_cost)} + ${tk(x.wear)} = ${tk(x.total)}`],
    [say("Shop cost of one piece", "প্রতি পিসে দোকান খরচ"), say("real cost of a month ÷ pieces sold", "মাসের আসল খরচ ÷ মাসে বিক্রি"), `${tk(x.total)} ÷ ${x.pieces} = ${tk(x.share)}`],
    [say("\"No loss\" price", "\"লোকসান নেই\" দাম") + name, say("buying price + packaging + shop cost of one piece", "কেনা দাম + প্যাকেট + প্রতি পিসে দোকান খরচ"), `${tk(p.cost)} + ${tk(x.extra)} + ${tk(x.share)} = ${tk(p.floor)}`],
    [say("Real profit a piece", "প্রতি পিসে আসল লাভ") + name, say("selling price − \"no loss\" price", "বিক্রির দাম − \"লোকসান নেই\" দাম"), `${tk(p.price)} − ${tk(p.floor)} = ${tk(p.real)}`],
    [say("Profit on buying price (markup)", "কেনা দামের ওপর লাভ (Markup)") + name, say("(selling − buying) ÷ buying × 100", "(বিক্রি − কেনা) ÷ কেনা × 100"), `${tk(p.price - p.cost)} ÷ ${tk(p.cost)} = ${Math.round(p.markup)}%`],
    [say("Profit on selling price (margin)", "বিক্রির দামের ওপর লাভ (Margin)") + name, say("(selling − buying) ÷ selling × 100", "(বিক্রি − কেনা) ÷ বিক্রি × 100"), `${tk(p.price - p.cost)} ÷ ${tk(p.price)} = ${Math.round(p.margin)}%`],
    [say("Left from an average piece", "গড়ে প্রতি পিসে হাতে থাকে"), say("average selling price − buying price − packaging", "গড় বিক্রির দাম − কেনা দাম − প্যাকেট"), `${tk(x.sales / x.pieces)} − ${tk(x.goods_sold / x.pieces)} − ${tk(x.extra)} = ${tk(x.left)}`],
    ...(x.even === null ? [] : [[say("Pieces for no loss (break-even)", "সমান সমান হতে কত পিস (Break-even)"), say("real cost of a month ÷ left from a piece", "মাসের আসল খরচ ÷ প্রতি পিসে হাতে থাকে"), `${tk(x.total)} ÷ ${tk(x.left)} = ${pcs(x.even)}`]]),
    [say("Real profit of the month", "মাসের আসল লাভ"), say("left from a piece × pieces sold − real cost of a month", "প্রতি পিসে হাতে থাকে × বিক্রি − মাসের আসল খরচ"), `${tk(x.left)} × ${x.pieces} − ${tk(x.total)} = ${tk(x.profit)}`],
  ];
});
</script>

<style scoped>
.pp-top { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 14px; margin-bottom: 18px; }
.pp-top h1 { margin: 0 0 4px; font-size: 1.4rem; font-weight: 700; color: var(--text-primary); }
.pp-top p, .pp-note, .pp section p { margin: 0; color: var(--text-secondary); font-size: 0.88rem; }
.pp-acts { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-start; }
.pp-grid { display: grid; grid-template-columns: minmax(0, 1fr) 330px; gap: 20px; align-items: start; }
.pp section { margin-bottom: 18px; }
.pp section h2 { display: flex; align-items: center; gap: 10px; margin: 0 0 4px; font-size: 1rem; font-weight: 600; color: var(--text-primary); }
.pp section h2 b { display: grid; place-items: center; width: 24px; height: 24px; border-radius: 50%; background: rgb(var(--primary-rgb) / 0.14); color: rgb(var(--primary-rgb)); font-size: 0.8rem; }
.pp section p { margin-bottom: 14px; }
.pp-line { display: flex; justify-content: space-between; align-items: center; gap: 14px; margin: 10px 0 0; color: var(--text-secondary); font-size: 0.88rem; }
.pp-line input { width: 140px; flex-shrink: 0; }
.pp-scroll { overflow-x: auto; margin-bottom: 10px; }
.pp .pp-in td, .pp .pp-in th { padding: 5px 8px 5px 0; border: 0; }
.pp .pp-in th { white-space: normal; vertical-align: bottom; }
.pp-in input { min-width: 74px; padding-inline: 10px; }
.pp-in td:first-child { width: 34%; }
.pp-in td:first-child input { min-width: 120px; }
.pp-x { width: 32px; height: 32px; border: 0; border-radius: 8px; background: none; color: var(--text-tertiary); }
.pp-x:hover { background: rgb(var(--danger-rgb) / 0.12); color: rgb(var(--danger-fg-rgb)); }
.pp-result { position: sticky; top: 84px; }
.pp-big { padding: 16px; border-radius: var(--radius-lg); text-align: center; }
.pp-big span { display: block; font-size: 0.85rem; }
.pp-big strong { font-size: 2rem; line-height: 1.25; }
.pp-big.good { background: rgb(var(--success-rgb) / 0.13); color: rgb(var(--success-fg-rgb)); }
.pp-big.bad { background: rgb(var(--danger-rgb) / 0.13); color: rgb(var(--danger-fg-rgb)); }
.pp-cut { display: block; margin: 16px 0 6px; color: var(--text-secondary); font-size: 0.88rem; }
.pp-cut span { display: flex; justify-content: space-between; margin-bottom: 6px; }
.pp-cut b { color: var(--text-primary); }
.pp-cut input { width: 100%; accent-color: rgb(var(--primary-rgb)); }
.pp-result dl { margin: 0; }
.pp-result dl div { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-top: 1px solid var(--border); font-size: 0.86rem; }
.pp-result dt { font-weight: 400; color: var(--text-secondary); }
.pp-result dd { margin: 0; font-weight: 600; color: var(--text-primary); white-space: nowrap; }
.pp-miss { margin: 14px 0 0; color: rgb(var(--danger-fg-rgb)); font-size: 0.84rem; }
.pp-wait { margin: 0; padding: 26px 6px; text-align: center; color: var(--text-secondary); }
.pp-h { margin: 26px 0 6px; font-size: 1.05rem; font-weight: 600; color: var(--text-primary); }
.pp-note { margin-bottom: 10px; }
.pp-tips { display: grid; gap: 8px; margin: 10px 0 0; padding: 0; list-style: none; }
.pp-tips li { display: flex; gap: 11px; padding: 11px 14px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--surface); color: var(--text-primary); font-size: 0.9rem; }
.pp-tips i { margin-top: 4px; color: rgb(var(--primary-rgb)); }
.pp-tips .bad i { color: rgb(var(--danger-fg-rgb)); }
.pp-tips .warn i { color: rgb(var(--warning-fg-rgb)); }
.pp-tips .good i { color: rgb(var(--success-fg-rgb)); }
.pp-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 20px; }
.pp-two th { white-space: normal; }
.pp-two th, .pp-two td { padding-inline: 11px; }
.pp-now td { background: rgb(var(--primary-rgb) / 0.07); }
.pp td small { display: inline; margin-left: 6px; }
.pp-bar { width: 45%; }
.pp-bar i { display: block; height: 10px; border-radius: 5px; }
.pp-bar .good { background: rgb(var(--success-rgb)); }
.pp-bar .bad { background: rgb(var(--danger-rgb)); }
.pp .iv-sums { margin-top: 10px; color: var(--text-secondary); font-size: 0.85rem; }
.pp details { margin-top: 26px; }
.pp summary { padding: 15px 18px; font-weight: 600; color: var(--text-primary); cursor: pointer; }
@media (max-width: 1199px) { .pp-grid { grid-template-columns: minmax(0, 1fr); } .pp-result { position: static; } }
@media (max-width: 640px) {
  .pp-in thead { display: none; }
  .pp-in tr { position: relative; display: grid; grid-template-columns: 1fr 1fr; gap: 8px 10px; padding: 12px 0; border-top: 1px solid var(--border); }
  .pp .pp-in td { padding: 0; }
  .pp-in td:first-child { grid-column: 1 / -1; width: auto; padding-right: 42px; }
  .pp-in td[data-label]::before { content: attr(data-label); display: block; margin-bottom: 4px; font-size: 0.76rem; color: var(--text-tertiary); }
  .pp-in td:last-child { position: absolute; top: 34px; right: 0; }
  .pp-in input, .pp-in td:first-child input { min-width: 0; width: 100%; }
  .pp th { white-space: normal; }
  .pp td, .pp th { padding-inline: 8px; }
}
@media (max-width: 900px) { .pp-two { grid-template-columns: minmax(0, 1fr); } }
</style>
