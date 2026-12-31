<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Customer groups', 'কাস্টমারের গ্রুপ')" :subtitle="say('Some groups fill by themselves, the others you choose.', 'কিছু গ্রুপ নিজে থেকেই ভরে, বাকিগুলো আপনি ঠিক করেন।')" />
    <template v-if="data">
      <section>
        <h2>{{ say("By themselves", "নিজে থেকে") }}</h2>
        <div class="iv-sums">
          <router-link v-for="s in SEGMENT_KEYS" :key="s" class="tile" :to="{ name: 'CrmCustomers', query: { segment: s } }">{{ segment(s) }}<strong>{{ data.auto[s] }}</strong><small>{{ about[s] }}</small></router-link>
        </div>
      </section>
      <section>
        <h2>{{ say("Your groups", "আপনার গ্রুপ") }}</h2>
        <p class="hint">{{ say("Open a customer to put them in a group.", "কাকে কোন গ্রুপে রাখবেন, সেটা কাস্টমারের পেজে গিয়ে ঠিক করুন।") }}</p>
        <list-card><tbody>
            <tr v-for="g in data.own" :key="g.id"><td><router-link class="name" :to="{ name: 'CrmCustomers', query: { group: g.id } }"><b>{{ g.title }}</b></router-link></td><td class="num">{{ say(`${g.count} customers`, `${g.count} জন`) }}</td><td class="acts"><button v-if="can('customer-category-edit')" type="button" class="btn btn-light btn-sm" @click="edit(g)">{{ say("Rename", "নাম বদলান") }}</button><button v-if="can('customer-category-delete')" type="button" class="btn btn-light btn-sm" @click="remove(g)">{{ say("Delete", "মুছুন") }}</button></td></tr>
            <tr v-if="!data.own.length"><td class="none">{{ say("No group yet", "এখনো কোনো গ্রুপ নেই") }}</td></tr>
          </tbody></list-card>
        <button v-if="can('customer-category-create')" type="button" class="btn btn-light btn-sm mt-2" @click="edit(null)">+ {{ say("New group", "নতুন গ্রুপ") }}</button>
      </section>
    </template>
    <pos-dialog v-if="open" :title="now ? say('Rename the group', 'গ্রুপের নাম বদলান') : say('New group', 'নতুন গ্রুপ')" @close="open = false">
      <form id="crm-group" @submit.prevent="save"><label class="iv-lab">{{ say("Name", "নাম") }}<input v-model.trim="title" class="form-control" data-first required maxlength="100" /></label></form>
      <template #footer><button type="button" class="btn btn-light" @click="open = false">{{ say("Cancel", "বাতিল") }}</button><button type="submit" form="crm-group" class="btn btn-primary" :disabled="busy">{{ say("Save", "সেভ করুন") }}</button></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import { can, get, say, send } from "../../AccountManagement/Books/books.js";
import { SEGMENT_KEYS, segment } from "./crm.js";

const [data, open, now, title, busy] = [ref(null), ref(false), ref(null), ref(""), ref(false)];
const load = () => get("/crm/groups").then((d) => (data.value = d)).catch(() => {});
load();
const about = computed(() => {
  const d = data.value?.away_days;
  return {
    new: say(`One order, in the last ${d} days`, `একবার কিনেছেন, গত ${d} দিনে`), regular: say(`Two or more orders, seen in the last ${d} days`, `দুই বা বেশি অর্ডার, গত ${d} দিনে এসেছেন`),
    away: say(`No order for ${d} days`, `${d} দিনে কোনো অর্ডার নেই`), none: say("Only written down", "শুধু নাম-নম্বর লেখা"), due: say("Still has to pay", "টাকা দেওয়া বাকি"),
  };
});
const edit = (g) => ([now.value, title.value, open.value] = [g, g?.title || "", true]);
async function save() {
  if (busy.value) return;
  busy.value = true;
  await send(now.value ? `/crm/groups/${now.value.id}` : "/crm/groups", { title: title.value }).then(() => ((open.value = false), load())).catch(() => {});
  busy.value = false;
}
async function remove(g) {
  if (!(await window.s_confirm(say(`Delete the group “${g.title}”? Its customers stay, only without this group.`, `“${g.title}” গ্রুপ মুছবেন? কাস্টমাররা থাকবে, শুধু এই গ্রুপে আর থাকবে না।`), say("Delete", "মুছুন")))) return;
  await send(`/crm/groups/${g.id}/delete`).then(load).catch(() => {});
}
</script>

<style scoped>
.tile strong { display: block; }
</style>
