<template>
  <span v-if="customer.phone" class="reach">
    <a class="btn btn-light btn-sm" :href="tel(customer.phone)" :title="say('Call', 'ফোন করুন')" :aria-label="say('Call', 'ফোন করুন')"><i class="fa-solid fa-phone" aria-hidden="true"></i></a>
    <button type="button" class="btn btn-light btn-sm" title="WhatsApp" aria-label="WhatsApp" @click="open = true"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i></button>
    <teleport v-if="open" to="body"><whats-app-dialog :customer="customer" @close="open = false" /></teleport>
  </span>
</template>

<script setup>
import { ref } from "vue";
import { say } from "../../AccountManagement/Books/books.js";
import WhatsAppDialog from "./WhatsAppDialog.vue";
import { tel } from "./crm.js";

defineProps({ customer: { type: Object, required: true } });
const open = ref(false);
</script>

<style scoped>
.reach { display: inline-flex; gap: 6px; vertical-align: middle; }
</style>
