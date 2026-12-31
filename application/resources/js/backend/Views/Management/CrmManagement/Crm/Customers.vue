<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Customers', 'কাস্টমার')" :subtitle="say('Everyone who orders with a phone number is added by itself.', 'ফোন নম্বর দিয়ে অর্ডার করলেই কাস্টমার নিজে থেকে এখানে চলে আসে।')">
      <template #actions><button type="button" class="btn btn-light btn-sm" :disabled="!data.items.length" @click="file"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i> {{ say("Export", "এক্সপোর্ট") }}</button> <button v-if="can('customer-create')" type="button" class="btn btn-primary btn-sm" @click="adding = true"><i class="fa-solid fa-plus" aria-hidden="true"></i> {{ say("New customer", "নতুন কাস্টমার") }}</button></template>
    </page-header>
    <p v-if="data.working" class="hint mt-0">{{ say("Older orders are still being added. Open this page again in a moment.", "পুরোনো অর্ডার এখনো যোগ হচ্ছে। একটু পরে পেজটা আবার খুলুন।") }}</p>
    <list-card v-bind="list.bind" :tabs="tabs" :placeholder="say('Name or phone', 'নাম বা ফোন')" :empty="data.items.length ? '' : say('No customer found', 'কোনো কাস্টমার পাওয়া যায়নি')" icon="fa-solid fa-users" v-on="list.on">
      <template #filters>
        <label class="form-group">{{ say("Group", "গ্রুপ") }}<select v-model="list.f.group" class="form-select"><option value="">{{ say("All groups", "সব গ্রুপ") }}</option><option v-for="g in data.groups" :key="g.id" :value="g.id">{{ g.title }}</option></select></label>
        <label class="form-group">{{ say("Order of the list", "কীভাবে সাজাবেন") }}<select v-model="list.f.sort" class="form-select"><option value="last">{{ say("Last order first", "শেষ অর্ডার আগে") }}</option><option value="bought">{{ say("Bought most first", "বেশি কেনা আগে") }}</option><option value="orders">{{ say("Most orders first", "বেশি অর্ডার আগে") }}</option><option value="name">{{ say("By name", "নাম অনুযায়ী") }}</option></select></label>
      </template>
      <thead><tr><th class="col-index">#</th><th>{{ say("Customer", "কাস্টমার") }}</th><th>{{ say("Group", "গ্রুপ") }}</th><th class="num">{{ say("Orders", "অর্ডার") }}</th><th class="num">{{ say("Bought", "মোট কেনা") }}</th><th class="num">{{ say("Due", "বাকি") }}</th><th>{{ say("Last order", "শেষ অর্ডার") }}</th><th>{{ say("Contact", "যোগাযোগ") }}</th></tr></thead>
      <tbody>
        <tr v-for="(c, i) in data.items" :key="c.id">
          <td class="col-index">{{ list.no(i) }}</td>
          <td><router-link v-if="sees" class="name" :to="{ name: 'CrmCustomer', params: { id: c.id } }"><b>{{ c.name || c.phone || "—" }}</b></router-link><b v-else>{{ c.name || c.phone || "—" }}</b><small v-if="c.name">{{ c.phone }}</small></td>
          <td><span class="status-badge" :class="seg_class(c.segment)">{{ segment(c.segment) }}</span> <span v-if="c.group" class="status-badge">{{ c.group }}</span></td>
          <td class="num">{{ c.orders_count }}</td><td class="num">{{ tk(c.bought) }}</td><td class="num" :class="{ low: c.due }">{{ c.due ? tk(c.due) : "—" }}</td><td>{{ day(c.last) || "—" }}</td>
          <td><reach-buttons :customer="c" /></td>
        </tr>
      </tbody>
    </list-card>
    <customer-form v-if="adding" :groups="data.groups" @close="adding = false" @saved="added" />
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useList } from "../../../../shared/helpers/use_list.js";
import { can, day, download, get, now, say, tk } from "../../AccountManagement/Books/books.js";
import CustomerForm from "./CustomerForm.vue";
import ReachButtons from "./ReachButtons.vue";
import { SEGMENT_KEYS, seg_class, segment } from "./crm.js";

const [route, router] = [useRoute(), useRouter()];
const sees = can("customer-details");
const list = useList((p) => get("/crm/customers", p), { filters: { group: "", sort: "last" }, start: { group: Number(route.query.group) || "" }, tab: route.query.segment || "", tabName: "segment", data: { groups: [], working: false } });
const data = list.data;
const adding = ref(false);
const tabs = computed(() => [{ value: "", label: say("All", "সব") }, ...SEGMENT_KEYS.map((s) => ({ value: s, label: segment(s) }))]);
const file = async () => {
  const rows = await list.everything().catch(() => null);
  rows && download(`customers-${now()}`, [[say("Name", "নাম"), say("Phone", "ফোন"), say("Kind", "ধরন"), say("Group", "গ্রুপ"), say("Orders", "অর্ডার"), say("Bought", "মোট কেনা"), say("Due", "বাকি"), say("Last order", "শেষ অর্ডার")], ...rows.map((c) => [c.name, c.phone, segment(c.segment), c.group, c.orders_count, c.bought, c.due, c.last?.slice(0, 10)])]);
};
function added(id) {
  adding.value = false;
  if (sees) router.push({ name: "CrmCustomer", params: { id } });
  else list.load();
}
</script>
