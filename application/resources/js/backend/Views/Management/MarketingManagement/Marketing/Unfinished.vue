<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Unfinished orders', 'অসম্পূর্ণ অর্ডার')" :subtitle="say('They wrote their number at the checkout but did not order. A call often brings the order.', 'এরা চেকআউটে নম্বর লিখেছেন, কিন্তু অর্ডার শেষ করেননি। একটা ফোন করলে অনেকেই অর্ডার দেন।')" />
    <list-card v-bind="list.bind" :tabs="tabs" :empty="data.items.length ? '' : say('Nobody here', 'এখানে কেউ নেই')" icon="fa-solid fa-cart-shopping" v-on="list.on">
      <thead><tr><th class="col-index">#</th><th>{{ say("Customer", "কাস্টমার") }}</th><th>{{ list.tab === "converted" ? say("Products and order", "পণ্য ও অর্ডার") : say("Products", "পণ্য") }}</th><th>{{ say("Time", "সময়") }}</th><th>{{ say("Contact", "যোগাযোগ") }}</th><th class="col-actions"></th></tr></thead>
      <tbody>
        <tr v-for="(l, i) in data.items" :key="l.id">
          <td class="col-index">{{ list.no(i) }}</td>
          <td><router-link v-if="l.customer_id && can('customer-details')" class="name" :to="{ name: 'CrmCustomer', params: { id: l.customer_id } }"><b>{{ l.name || l.phone }}</b></router-link><b v-else>{{ l.name || l.phone }}</b><small v-if="l.name">{{ l.phone }}</small></td>
          <td class="text-wrap">{{ l.products || "—" }}<small v-if="l.order"><router-link v-if="can('order-details')" :to="`/order/details/${l.order.slug}`">{{ l.order.number }}</router-link><template v-else>{{ l.order.number }}</template> · {{ tk(l.order.total) }}</small></td>
          <td>{{ clock(l.time) }}<small v-if="l.from">{{ l.from }}</small></td>
          <td><reach-buttons :customer="{ name: l.name, phone: l.phone }" /></td>
          <td class="col-actions"><row-menu v-if="list.tab !== 'converted' && can('customer-next-contact-date-create')" :items="actions(l)" /></td>
        </tr>
      </tbody>
    </list-card>
    <p class="hint mt-2">{{ say("A number comes here 15 minutes after it was written. If they order themselves, it leaves the list.", "নম্বর লেখার ১৫ মিনিট পর এখানে আসে। নিজে অর্ডার করলে তালিকা থেকে সরে যায়।") }}</p>

    <pos-dialog v-if="now" :title="say('Call later', 'পরে ফোন করব')" @close="now = null">
      <form id="mk-call" @submit.prevent="change(now, { action: 'follow', ...form })">
        <label class="iv-lab">{{ say("Call on", "কবে ফোন করবেন") }}<input v-model="form.next_date" class="form-control" data-first type="date" :min="data.today" required /></label>
        <label class="iv-lab">{{ say("What for (optional)", "কী জন্য (না লিখলেও চলে)") }}<input v-model.trim="form.why" class="form-control" maxlength="500" /></label>
        <p class="hint mt-1">{{ say("It goes to the Follow-ups page, and the number to your customers.", "এটা ফলো-আপ পেজে যাবে, আর নম্বরটা কাস্টমারের তালিকায় যোগ হবে।") }}</p>
      </form>
      <template #footer><button type="button" class="btn btn-light" @click="now = null">{{ say("Cancel", "বাতিল") }}</button><button type="submit" form="mk-call" class="btn btn-primary">{{ say("Save", "সেভ করুন") }}</button></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import { clock } from "../../Pos/receipt.js";
import { useList } from "../../../../shared/helpers/use_list.js";
import { can, get, say, send, tk } from "../../AccountManagement/Books/books.js";
import ReachButtons from "../../CrmManagement/Crm/ReachButtons.vue";

const list = useList((p) => get("/marketing/unfinished", p), { tab: "new", search: false, data: { today: "" } });
const data = list.data;
const tabs = computed(() => [["new", say("To call", "ফোন করতে হবে")], ["followed", say("Call planned", "পরে ফোন করব")], ["converted", say("Ordered later", "পরে অর্ডার করেছেন")], ["dropped", say("Not needed", "লাগবে না")]].map(([value, label]) => ({ value, label, count: data.counts[value] })));
const now = ref(null);
const form = reactive({ next_date: "", why: "" });
const actions = (l) => [
  list.tab !== "dropped" && { label: list.tab === "followed" ? say("Another day", "অন্য দিন") : say("Call later", "পরে ফোন করব"), icon: "fa-regular fa-calendar", run: () => plan(l) },
  list.tab === "new" ? { label: say("Not needed", "লাগবে না"), icon: "fa-solid fa-xmark", danger: true, run: () => change(l, { action: "drop" }) } : { label: say("Back to the list", "তালিকায় ফেরত"), icon: "fa-solid fa-rotate-left", run: () => change(l, { action: "back" }) },
];
const plan = (l) => {
  Object.assign(form, { next_date: data.today, why: (say("Did not finish the order", "অর্ডার শেষ করেননি") + (l.products ? `: ${l.products}` : "")).slice(0, 500) });
  now.value = l;
};
const change = (l, body) => send(`/marketing/unfinished/${l.id}`, { ...body, why: body.why || null }).then(() => ((now.value = null), window.s_alert(say("Saved", "সেভ হয়েছে")), list.again())).catch(() => {});
</script>
