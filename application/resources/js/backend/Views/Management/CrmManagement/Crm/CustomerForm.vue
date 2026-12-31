<template>
  <pos-dialog :title="customer ? say('Edit customer', 'কাস্টমারের তথ্য বদলান') : say('New customer', 'নতুন কাস্টমার')" @close="$emit('close')">
    <form id="crm-customer" @submit.prevent="save">
      <label class="iv-lab">{{ say("Name", "নাম") }}<input v-model.trim="form.name" class="form-control" data-first required maxlength="120" /></label>
      <label class="iv-lab">{{ say("Phone number", "ফোন নম্বর") }}<input v-model.trim="form.phone" class="form-control" type="tel" required maxlength="20" placeholder="01XXXXXXXXX" :disabled="customer?.account" /></label>
      <p v-if="customer?.account" class="hint">{{ say("They log in to the website with this number, so it stays.", "এই নম্বর দিয়ে কাস্টমার ওয়েবসাইটে লগইন করেন, তাই এটা বদলানো যায় না।") }}</p>
      <label class="iv-lab">{{ say("Group", "গ্রুপ") }}<select v-model="form.group" class="form-control"><option :value="null">{{ say("No group", "কোনো গ্রুপ নেই") }}</option><option v-for="g in groups" :key="g.id" :value="g.id">{{ g.title }}</option></select></label>
      <div class="two">
        <label class="iv-lab">{{ say("Size (optional)", "সাইজ (না লিখলেও চলে)") }}<input v-model.trim="form.size" class="form-control" maxlength="60" placeholder="54" /></label>
        <label class="iv-lab">{{ say("Height (optional)", "লম্বা (না লিখলেও চলে)") }}<input v-model.trim="form.height" class="form-control" maxlength="60" placeholder="5'3&quot;" /></label>
      </div>
      <label class="iv-lab">{{ say("Likes (optional)", "পছন্দ (না লিখলেও চলে)") }}<input v-model.trim="form.likes" class="form-control" maxlength="500" :placeholder="say('For example: black, loose, Dubai cherry', 'যেমন: কালো রং, ঢিলেঢালা, দুবাই চেরি কাপড়')" /></label>
      <label class="iv-lab">{{ say("E-mail (optional)", "ইমেইল (না লিখলেও চলে)") }}<input v-model.trim="form.email" class="form-control" type="email" maxlength="150" /></label>
      <label class="iv-lab">{{ say("Address (optional)", "ঠিকানা (না লিখলেও চলে)") }}<textarea v-model.trim="form.address" class="form-control" rows="2" maxlength="500"></textarea></label>
    </form>
    <template #footer><button type="button" class="btn btn-light" @click="$emit('close')">{{ say("Cancel", "বাতিল") }}</button><button type="submit" form="crm-customer" class="btn btn-primary" :disabled="busy">{{ say("Save", "সেভ করুন") }}</button></template>
  </pos-dialog>
</template>

<script setup>
import { reactive, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import { say, send } from "../../AccountManagement/Books/books.js";

const props = defineProps({ customer: { type: Object, default: null }, groups: { type: Array, default: () => [] } });
const emit = defineEmits(["close", "saved"]);
const c = props.customer || {};
const form = reactive({ name: c.name || "", phone: c.phone || "", group: c.group_id || null, email: c.email || "", address: c.address || "", size: c.size || "", height: c.height || "", likes: c.likes || "", district: c.district || null, thana: c.thana || null });
const busy = ref(false);
async function save() {
  if (busy.value) return;
  busy.value = true;
  try {
    emit("saved", (await send(c.id ? `/crm/customers/${c.id}` : "/crm/customers", form)).id);
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
.two { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0 16px; }
</style>
