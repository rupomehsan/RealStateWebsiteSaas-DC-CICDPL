<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Promo codes', 'প্রোমো কোড')" :subtitle="say('Buyers write the code at the checkout and get a discount.', 'কাস্টমার চেকআউটে কোড লিখলে ছাড় পাবেন।')">
      <template #actions><button v-if="can('promo-code-create')" type="button" class="btn btn-primary btn-sm" @click="edit(null)">+ {{ say("New code", "নতুন কোড") }}</button></template>
    </page-header>
    <list-card v-bind="list.bind" :tabs="tabs" :placeholder="say('Code or note', 'কোড বা নোট')" :empty="data.items.length ? '' : say('No code here', 'এখানে কোনো কোড নেই')" icon="fa-solid fa-ticket" v-on="list.on">
      <thead><tr><th class="col-index">#</th><th>{{ say("Code", "কোড") }}</th><th>{{ say("Discount", "ছাড়") }}</th><th class="num">{{ say("Used", "ব্যবহার") }}</th><th class="num">{{ say("Sales with it", "এই কোডে বিক্রি") }}</th><th class="num">{{ say("Discount given", "ছাড় গেছে") }}</th><th>{{ say("State", "অবস্থা") }}</th><th class="col-actions"></th></tr></thead>
      <tbody>
        <tr v-for="(p, i) in data.items" :key="p.id">
          <td class="col-index">{{ list.no(i) }}</td>
          <td><b>{{ p.code }}</b><small v-if="p.about">{{ p.about }}</small></td>
          <td class="text-wrap">{{ gives(p) }}<small>{{ rules(p) }}</small></td>
          <td class="num">{{ p.uses ? `${p.used} / ${p.uses}` : p.used }}</td><td class="num">{{ tk(p.sales) }}</td><td class="num">{{ tk(p.given) }}</td>
          <td><span class="status-badge" :class="TONE[p.state]">{{ states[p.state] }}</span></td>
          <td class="col-actions"><row-menu :items="actions(p)" /></td>
        </tr>
      </tbody>
    </list-card>
    <p class="hint mt-2">{{ say("Cancelled orders are not counted. Returned orders count as used, but not as sales.", "বাতিল অর্ডার গোনা হয় না। ফেরত আসা অর্ডার ব্যবহার হিসেবে গোনা হয়, বিক্রি হিসেবে নয়।") }}</p>

    <pos-dialog v-if="open" :title="now ? say('Edit the code', 'কোড বদলান') : say('New promo code', 'নতুন প্রোমো কোড')" @close="open = false">
      <form id="mk-promo" @submit.prevent="save">
        <label class="iv-lab">{{ say("Code", "কোড") }}<input v-model.trim="form.code" class="form-control up" data-first required maxlength="50" pattern="[A-Za-z0-9_\-]+" placeholder="EID10" /></label>
        <div class="two">
          <label class="iv-lab">{{ say("Kind of discount", "ছাড়ের ধরন") }}<select v-model="form.type" class="form-control"><option value="percentage">{{ say("Percent (%)", "শতকরা (%)") }}</option><option value="fixed">{{ say("Fixed amount (৳)", "নির্দিষ্ট টাকা (৳)") }}</option></select></label>
          <label class="iv-lab">{{ form.type === "percentage" ? say("How many percent", "কত শতাংশ") : say("How much (৳)", "কত টাকা") }}<input v-model="form.value" class="form-control" type="number" min="1" :max="form.type === 'percentage' ? 100 : null" step="any" required /></label>
          <label v-if="form.type === 'percentage'" class="iv-lab">{{ say("Never more than ৳", "সর্বোচ্চ ছাড় (৳)") }}<input v-model="form.most" class="form-control" type="number" min="1" step="any" :placeholder="none" /></label>
          <label class="iv-lab">{{ say("Cart of at least ৳", "কমপক্ষে কত টাকার কেনাকাটা") }}<input v-model="form.from_total" class="form-control" type="number" min="0" step="any" :placeholder="none" /></label>
          <label class="iv-lab">{{ say("Uses in total", "মোট কতবার চলবে") }}<input v-model="form.uses" class="form-control" type="number" min="1" :placeholder="none" /></label>
          <label class="iv-lab">{{ say("Uses per buyer", "একজন কতবার পারবেন") }}<input v-model="form.each" class="form-control" type="number" min="1" :placeholder="none" /></label>
          <label class="iv-lab">{{ say("First day", "শুরুর দিন") }}<input v-model="form.first" class="form-control" type="date" /></label>
          <label class="iv-lab">{{ say("Last day", "শেষ দিন") }}<input v-model="form.last" class="form-control" type="date" :min="form.first || null" /></label>
        </div>
        <div v-if="data.categories.length" class="iv-lab">
          {{ say("Only for these categories", "শুধু এই ক্যাটাগরির পণ্যে") }}
          <div class="cats"><label v-for="c in data.categories" :key="c.id"><input v-model="form.categories" type="checkbox" class="form-check-input" :value="c.id" /> {{ c.name }}</label></div>
          <small>{{ say("Choose none for all products. Sub-categories are included.", "কিছু না বাছলে সব পণ্যে চলবে। বাছলে তার সাব-ক্যাটাগরিও ধরা হবে।") }}</small>
        </div>
        <label class="iv-lab">{{ say("Note for yourself (optional)", "নিজের জন্য নোট (না লিখলেও চলে)") }}<input v-model.trim="form.about" class="form-control" maxlength="255" /></label>
      </form>
      <template #footer><button type="button" class="btn btn-light" @click="open = false">{{ say("Cancel", "বাতিল") }}</button><button type="submit" form="mk-promo" class="btn btn-primary" :disabled="busy">{{ say("Save", "সেভ করুন") }}</button></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import { slice, useList } from "../../../../shared/helpers/use_list.js";
import PosDialog from "../../Pos/PosDialog.vue";
import { can, day, get, say, send, tk } from "../../AccountManagement/Books/books.js";

const TONE = { running: "is-success", used_up: "is-warning", waiting: "is-info", ended: "is-danger" };
// a shop has few codes: all of them come at once, and are searched here
const list = useList(async ({ q, state, page, limit }) => {
  const d = await get("/marketing/promos");
  const found = d.items.filter((p) => !q || `${p.code} ${p.about || ""}`.toLowerCase().includes(q.toLowerCase()));
  const counts = found.reduce((all, p) => ({ ...all, [p.state]: (all[p.state] || 0) + 1 }), { "": found.length });
  return { categories: d.categories, counts, ...slice(found.filter((p) => !state || p.state === state), page, limit) };
}, { tabName: "state", data: { categories: [] } });
const [data, load] = [list.data, list.again];
const [open, now, busy] = [ref(false), ref(null), ref(false)];
const form = reactive({});
const tabs = computed(() => [["", say("All", "সব")], ...Object.entries(states.value)].map(([value, label]) => ({ value, label, count: data.counts[value] || 0 })));
const actions = (p) => [
  { label: say("Copy", "কপি"), icon: "fa-regular fa-copy", run: () => copy(p.code) },
  can("promo-code-edit") && { label: say("Edit", "বদলান"), icon: "fa-regular fa-pen-to-square", run: () => edit(p) },
  can("promo-code-edit") && { label: p.on ? say("Turn off", "বন্ধ করুন") : say("Turn on", "চালু করুন"), icon: "fa-solid fa-power-off", run: () => turn(p) },
  can("promo-code-delete") && { label: say("Delete", "মুছুন"), icon: "fa-regular fa-trash-can", danger: true, run: () => remove(p) },
];

const none = computed(() => say("no limit", "সীমা নেই"));
const states = computed(() => ({ running: say("Running", "চলছে"), off: say("Off", "বন্ধ"), ended: say("Ended", "মেয়াদ শেষ"), used_up: say("Used up", "সীমা শেষ"), waiting: say("Not started", "শুরু হয়নি") }));
const gives = (p) => (p.type === "percentage" ? `${p.value}%` : tk(p.value)) + (p.type === "percentage" && p.most ? say(` (up to ${tk(p.most)})`, ` (সর্বোচ্চ ${tk(p.most)})`) : "");
const rules = (p) => [
  p.from_total && say(`from ${tk(p.from_total)}`, `কমপক্ষে ${tk(p.from_total)}`),
  p.each && say(`${p.each}× per buyer`, `একজন ${p.each} বার`),
  p.first && say(`from ${day(p.first)}`, `${day(p.first)} থেকে`),
  p.last && say(`until ${day(p.last)}`, `${day(p.last)} পর্যন্ত`),
  p.categories.length && data.categories.filter((c) => p.categories.includes(c.id)).map((c) => c.name).join(", "),
].filter(Boolean).join(" · ");

function edit(p) {
  now.value = p;
  Object.assign(form, { code: p?.code || "", about: p?.about || "", type: p?.type || "percentage", value: p?.value || "", most: p?.most || "", from_total: p?.from_total || "", uses: p?.uses || "", each: p ? p.each || "" : 1, first: p?.first || "", last: p?.last || "", categories: [...(p?.categories || [])] });
  open.value = true;
}
async function save() {
  if (busy.value) return;
  busy.value = true;
  try {
    await send(`/marketing/promos${now.value ? `/${now.value.id}` : ""}`, Object.fromEntries(Object.entries(form).map(([k, v]) => [k, v === "" ? null : v])));
    open.value = false;
    window.s_alert(say("Saved", "সেভ হয়েছে"));
    load();
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
const turn = (p) => send(`/marketing/promos/${p.id}/turn`, { on: !p.on }).then(load).catch(() => {});
const copy = (code) => navigator.clipboard?.writeText(code).then(() => window.s_alert(say("Copied", "কপি হয়েছে")));
async function remove(p) {
  if (!(await window.s_confirm(say(`Delete ${p.code}? Orders that used it stay as they are.`, `${p.code} মুছবেন? আগের অর্ডারগুলো যেমন আছে তেমনই থাকবে।`), say("Delete", "মুছুন")))) return;
  await send(`/marketing/promos/${p.id}/delete`).then(load).catch(() => {});
}
</script>

<style scoped>
.up { text-transform: uppercase; }
.up::placeholder { text-transform: none; }
.two { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0 16px; align-items: end; }
.cats { display: flex; flex-wrap: wrap; gap: 8px 18px; max-height: 150px; margin: 8px 0; overflow: auto; }
.cats label { display: inline-flex; align-items: center; gap: 7px; margin: 0; font-weight: 400; }
.cats input { margin: 0; }
</style>
