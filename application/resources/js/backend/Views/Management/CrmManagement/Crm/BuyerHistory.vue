<template>
  <div v-if="h" class="buyer" :class="{ warn }" translate="no">
    <div>
      <b>{{ say("This buyer before", "এই কাস্টমারের আগের অর্ডার") }}</b>
      <p v-if="!h.total">{{ say("First order from this phone number.", "এই নম্বর থেকে এটাই প্রথম অর্ডার।") }}</p>
      <p v-else>{{ say(`${h.total} orders before:`, `আগে ${h.total}টা অর্ডার:`) }} <span class="good">{{ say(`${h.delivered} taken`, `${h.delivered}টা নিয়েছেন`) }}</span> · <span :class="{ bad: h.returned }">{{ say(`${h.returned} returned`, `${h.returned}টা ফেরত`) }}</span> · {{ say(`${h.cancelled} cancelled`, `${h.cancelled}টা বাতিল`) }}<template v-if="open"> · {{ say(`${open} on the way`, `${open}টা চলছে`) }}</template></p>
      <p v-if="warn" class="bad">{{ say("Call before you send it, or take the delivery charge first.", "পাঠানোর আগে ফোন করে নিশ্চিত হোন, বা ডেলিভারি চার্জ আগে নিন।") }}</p>
      <p v-if="wears">{{ wears }}</p>
    </div>
    <router-link v-if="h.customer" class="btn btn-light btn-sm" :to="{ name: 'CrmCustomer', params: { id: h.customer.id } }">{{ say("See the customer", "কাস্টমার দেখুন") }}</router-link>
  </div>
</template>

<script setup>
import axios from "axios";
import { computed, ref } from "vue";
import { say } from "../../AccountManagement/Books/books.js";

const props = defineProps({ orderId: { type: Number, required: true } });
const h = ref(null);
// an extra on the page of the order: without it the page works as before
axios.get(`crm/order-history/${props.orderId}`, { noCache: true }).then((r) => (h.value = r.data.data)).catch(() => {});
const open = computed(() => h.value.total - h.value.delivered - h.value.returned - h.value.cancelled);
const warn = computed(() => h.value.returned > 0 && h.value.returned >= h.value.delivered);
const wears = computed(() => {
  const c = h.value.customer || {};
  return [c.group && `${say("Group", "গ্রুপ")}: ${c.group}`, c.size && `${say("Size", "সাইজ")}: ${c.size}`, c.height && `${say("Height", "লম্বা")}: ${c.height}`, c.likes && `${say("Likes", "পছন্দ")}: ${c.likes}`].filter(Boolean).join(" · ");
});
</script>

<style scoped>
.buyer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px 16px; margin: 18px 0; padding: 14px 18px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--surface); color: var(--text-primary); font-size: 0.9rem; }
.buyer.warn { border-color: rgb(var(--danger-fg-rgb)); }
.buyer p { margin: 4px 0 0; color: var(--text-secondary); }
.buyer .good { color: rgb(var(--success-fg-rgb)); font-weight: 600; }
.buyer .bad { color: rgb(var(--danger-fg-rgb)); font-weight: 600; }
</style>
