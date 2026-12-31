<template>
  <div class="iv bk" translate="no">
    <pos-dialog :title="`WhatsApp · ${customer.name || customer.phone}`" @close="$emit('close')">
      <div class="pick">
        <button v-for="(t, i) in texts" :key="i" type="button" class="btn btn-sm" :class="chosen === i ? 'btn-primary' : 'btn-light'" :aria-pressed="chosen === i" @click="choose(i)">{{ t.title }}</button>
      </div>
      <label class="iv-lab">{{ say("Message (you can change it)", "মেসেজ (চাইলে বদলান)") }}<textarea v-model="text" class="form-control" data-first rows="6" maxlength="1500"></textarea></label>
      <p class="hint mb-0">{{ say("WhatsApp opens with this text. It goes out when you press send there.", "এই লেখাসহ WhatsApp খুলবে। ওখানে আপনি পাঠালে তবেই যাবে।") }} <router-link v-if="can('customer-edit')" :to="{ name: 'CrmSettings' }" @click="$emit('close')">{{ say("Change the ready texts", "তৈরি লেখাগুলো বদলান") }}</router-link></p>
      <template #footer><button type="button" class="btn btn-light" @click="$emit('close')">{{ say("Cancel", "বাতিল") }}</button><a class="btn btn-primary" :href="whatsapp(customer.phone, text)" target="_blank" rel="noopener" @click="$emit('close')"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> {{ say("Open WhatsApp", "WhatsApp খুলুন") }}</a></template>
    </pos-dialog>
  </div>
</template>

<script setup>
import { ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import { can, say } from "../../AccountManagement/Books/books.js";
import { fill, ready_texts, whatsapp } from "./crm.js";

const props = defineProps({ customer: { type: Object, required: true } });
defineEmits(["close"]);
const [texts, chosen, text] = [ref([]), ref(-1), ref("")];
const choose = (i) => ([chosen.value, text.value] = [i, fill(texts.value[i].text, props.customer)]);
ready_texts().then((t) => (texts.value = t)).catch(() => {});
</script>

<style scoped>
.pick { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
.hint { margin-top: 0 !important; }
</style>
