<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Follow-ups', 'ফলো-আপ')" :subtitle="say('Whom to call. On the day, the bell reminds you.', 'কাকে কবে ফোন করবেন। দিন এলে উপরের ঘণ্টায় মনে করিয়ে দেবে।')">
      <template #actions><router-link v-if="can('customer-edit')" class="btn btn-light btn-sm" :to="{ name: 'CrmSettings' }"><i class="fa-solid fa-gear" aria-hidden="true"></i> {{ say("Automatic calls", "নিজে থেকে ফলো-আপ") }}</router-link> <button v-if="can('customer-next-contact-date-create')" type="button" class="btn btn-primary btn-sm" @click="finding = true"><i class="fa-solid fa-plus" aria-hidden="true"></i> {{ say("Plan a call", "ফোনের দিন ঠিক করুন") }}</button></template>
    </page-header>
    <list-card v-bind="list.bind" :tabs="tabs" :empty="data.items.length ? '' : list.tab === 'due' ? say('Nobody to call today', 'আজ কাউকে ফোন করার নেই') : say('Nothing here yet', 'এখানে এখনো কিছু নেই')" icon="fa-solid fa-phone" v-on="list.on">
      <thead><tr><th class="col-index">#</th><th>{{ say("Day", "দিন") }}</th><th>{{ say("Customer", "কাস্টমার") }}</th><th>{{ say("What for", "কী জন্য") }}</th><th>{{ say("Contact", "যোগাযোগ") }}</th><th class="col-actions"></th></tr></thead>
      <tbody>
        <tr v-for="(f, i) in data.items" :key="f.id">
          <td class="col-index">{{ list.no(i) }}</td>
          <td><b :class="list.tab === 'due' ? (f.date < data.today ? 'out' : 'low') : ''">{{ f.date === data.today ? say("Today", "আজ") : day(f.date) }}</b></td>
          <td><router-link v-if="sees" class="name" :to="{ name: 'CrmCustomer', params: { id: f.customer.id } }"><b>{{ f.customer.name || f.customer.phone }}</b></router-link><b v-else>{{ f.customer.name || f.customer.phone }}</b> <span v-if="f.customer.group" class="status-badge">{{ f.customer.group }}</span><small>{{ [f.customer.name && f.customer.phone, f.customer.due && `${say("Due", "বাকি")} ${tk(f.customer.due)}`].filter(Boolean).join(" · ") }}</small></td>
          <td class="text-wrap">{{ f.why || "—" }}<small v-if="f.last_note">{{ say("Last note", "শেষ নোট") }}: {{ f.last_note.slice(0, 120) }}</small></td>
          <td><reach-buttons :customer="f.customer" /><button v-if="changes" type="button" class="btn btn-primary btn-sm ms-2" @click="act('done', f)">{{ say("Called", "কথা হয়েছে") }}</button></td>
          <td class="col-actions"><row-menu v-if="changes" :items="[{ label: say('Another day', 'অন্য দিন'), icon: 'fa-regular fa-calendar', run: () => act('move', f) }, { label: say('Not needed', 'লাগবে না'), icon: 'fa-solid fa-xmark', danger: true, run: () => drop(f) }]" /></td>
        </tr>
      </tbody>
    </list-card>

    <pos-dialog v-if="finding" :title="say('Which customer?', 'কোন কাস্টমার?')" @close="finding = false">
      <div class="iv-bar"><input v-model.trim="q" type="search" class="form-control grow" data-first :placeholder="say('Name or phone', 'নাম বা ফোন')" @keydown.enter.prevent="search" /><button type="button" class="btn btn-primary" @click="search">{{ say("Find", "খুঁজুন") }}</button></div>
      <list-card v-if="found" plain><tbody>
        <tr v-for="c in found" :key="c.id"><td><b>{{ c.name || c.phone }}</b><small>{{ c.phone }}</small></td><td class="acts"><button type="button" class="btn btn-light btn-sm" @click="choose(c)">{{ say("Choose", "বাছুন") }}</button></td></tr>
        <tr v-if="!found.length"><td class="none">{{ say("No customer found", "কোনো কাস্টমার পাওয়া যায়নি") }}</td></tr>
      </tbody></list-card>
    </pos-dialog>
    <call-dialog v-if="dialog" :customer="dialog.customer" :mode="dialog.mode" :call="dialog.call" :today="data.today" @close="dialog = null" @saved="saved" />
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import { useList } from "../../../../shared/helpers/use_list.js";
import { can, day, get, say, send, tk } from "../../AccountManagement/Books/books.js";
import CallDialog from "./CallDialog.vue";
import ReachButtons from "./ReachButtons.vue";

const sees = can("customer-details");
const list = useList((p) => get("/crm/follow-ups", p), { tab: "due", search: false, data: { today: "" } });
const data = list.data;
const [finding, q, found, dialog] = [ref(false), ref(""), ref(null), ref(null)];
const tabs = computed(() => [{ value: "due", label: say("Today", "আজ"), count: data.counts.due }, { value: "later", label: say("Later", "পরে"), count: data.counts.later }, { value: "done", label: say("Done", "হয়ে গেছে") }]);
const changes = computed(() => list.tab !== "done" && can("customer-next-contact-date-edit"));
const search = () => get("/crm/customers", { q: q.value }).then((d) => (found.value = d.items.slice(0, 8))).catch(() => {});
const choose = (c) => ((finding.value = false), (dialog.value = { customer: c, mode: "move", call: null }));
const act = (mode, f) => (dialog.value = { customer: f.customer, mode, call: f });
function saved() {
  dialog.value = null;
  window.s_alert(say("Saved", "সেভ হয়েছে"));
  list.again();
}
async function drop(f) {
  if (!(await window.s_confirm(say("Take this call off the list?", "এই ফোনটা তালিকা থেকে সরাবেন?"), say("Take off", "সরান")))) return;
  await send(`/crm/follow-ups/${f.id}`, { action: "drop" }).then(list.again).catch(() => {});
}
</script>
