<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Messages', 'মেসেজ')" :subtitle="say('Questions and complaints sent from the Contact page of your website.', 'আপনার ওয়েবসাইটের যোগাযোগ পেজ থেকে পাঠানো প্রশ্ন ও অভিযোগ।')">
      <template #actions><a class="btn btn-light btn-sm" href="/contact" target="_blank" rel="noopener">{{ say("See the page", "পেজটা দেখুন") }}</a></template>
    </page-header>
    <list-card v-bind="list.bind" :tabs="tabs" :placeholder="say('Name, phone or words', 'নাম, ফোন বা লেখা')" :empty="data.items.length ? '' : say('No message', 'কোনো মেসেজ নেই')" icon="fa-regular fa-envelope" v-on="list.on">
      <thead><tr><th class="col-index">#</th><th>{{ say("From", "কে পাঠিয়েছেন") }}</th><th>{{ say("Message", "মেসেজ") }}</th><th>{{ say("State", "অবস্থা") }}</th><th>{{ say("Contact", "যোগাযোগ") }}</th><th class="col-actions"></th></tr></thead>
      <tbody>
        <tr v-for="(m, i) in data.items" :key="m.id">
          <td class="col-index">{{ list.no(i) }}</td>
          <td><router-link v-if="m.customer_id && sees" class="name" :to="{ name: 'CrmCustomer', params: { id: m.customer_id } }"><b>{{ m.name || m.phone || "—" }}</b></router-link><b v-else>{{ m.name || "—" }}</b><small v-if="m.phone">{{ m.phone }}</small><small v-if="m.email">{{ m.email }}</small><small>{{ clock(m.time) }}</small></td>
          <td class="text-wrap text"><span v-if="m.topic" class="status-badge" :class="{ 'is-warning': m.topic === 'complaint' }">{{ topic(m.topic) }}</span><div>{{ m.text }}</div><small v-if="m.admin_note">{{ say("Your note", "আপনার নোট") }}: {{ m.admin_note }}</small></td>
          <td><span class="status-badge" :class="stage_class(m.stage)">{{ stage(m.stage) }}</span></td>
          <td><reach-buttons :customer="{ name: m.name, phone: m.phone }" /></td>
          <td class="col-actions"><row-menu :items="actions(m)" /></td>
        </tr>
      </tbody>
    </list-card>
    <pos-dialog v-if="now" :title="say('Your note', 'আপনার নোট')" @close="now = null">
      <form id="crm-msg" @submit.prevent="set(now, now.stage, note)"><label class="iv-lab">{{ say("Only you see it, not the customer", "শুধু আপনি দেখবেন, কাস্টমার নয়") }}<textarea v-model.trim="note" class="form-control" data-first rows="3" maxlength="1000"></textarea></label></form>
      <template #footer><button type="button" class="btn btn-light" @click="now = null">{{ say("Cancel", "বাতিল") }}</button><button type="submit" form="crm-msg" class="btn btn-primary">{{ say("Save", "সেভ করুন") }}</button></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import { clock } from "../../Pos/receipt.js";
import { useList } from "../../../../shared/helpers/use_list.js";
import { can, get, say, send } from "../../AccountManagement/Books/books.js";
import ReachButtons from "./ReachButtons.vue";
import { STAGE_KEYS, stage, stage_class, topic } from "./crm.js";

const sees = can("customer-details");
const list = useList((p) => get("/crm/messages", p), { tabName: "stage" });
const data = list.data;
const [now, note] = [ref(null), ref("")];
const tabs = computed(() => [{ value: "", label: say("All", "সব") }, ...STAGE_KEYS.map((s) => ({ value: s, label: stage(s), count: data.counts[s] }))]);
const actions = (m) => [
  ...(can("contact-request-edit") ? [...STAGE_KEYS.filter((s) => s !== m.stage).map((s) => ({ label: `${say("Mark as", "অবস্থা")}: ${stage(s)}`, icon: "fa-regular fa-circle-check", run: () => set(m, s) })), { label: say("Note", "নোট"), icon: "fa-regular fa-pen-to-square", run: () => write(m) }] : []),
  !m.customer_id && m.phone && can("customer-create") && { label: say("Add as customer", "কাস্টমার করুন"), icon: "fa-solid fa-user-plus", run: () => add(m) },
  can("contact-request-delete") && { label: say("Delete", "মুছুন"), icon: "fa-regular fa-trash-can", danger: true, run: () => remove(m) },
];
const write = (m) => ([now.value, note.value] = [m, m.admin_note || ""]);
const set = (m, to, words) => send(`/crm/messages/${m.id}`, { stage: to, ...(words === undefined ? {} : { admin_note: words || null }) }).then(() => (now.value = null)).catch(() => {}).finally(list.again);
const add = (m) => send(`/crm/messages/${m.id}/customer`).then(() => window.s_alert(say("Added to customers", "কাস্টমারের তালিকায় যোগ হয়েছে"))).catch(() => {}).finally(list.again);
async function remove(m) {
  if (!(await window.s_confirm(say("Delete this message?", "এই মেসেজ মুছবেন?"), say("Delete", "মুছুন")))) return;
  await send(`/crm/messages/${m.id}/delete`).then(list.again).catch(() => {});
}
</script>

<style scoped>
.iv .table td.text { min-width: 260px; }
.text div { margin-top: 4px; white-space: pre-line; }
</style>
