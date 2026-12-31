<template>
  <pos-dialog :title="title" @close="$emit('close')">
    <form id="crm-call" @submit.prevent="save">
      <p class="who"><b>{{ customer.name || customer.phone }}</b> <span v-if="customer.name">{{ customer.phone }}</span> <reach-buttons :customer="customer" /></p>
      <label v-if="mode !== 'move'" class="iv-lab">{{ mode === "done" ? say("What was said (optional)", "কী কথা হলো (না লিখলেও চলে)") : say("What was talked about", "কী কথা হলো") }}<textarea v-model.trim="form.text" class="form-control" data-first rows="3" maxlength="2000" :required="mode === 'note'"></textarea></label>
      <label class="iv-lab">{{ mode === "move" ? say("Call on", "কবে ফোন করবেন") : say("Call again on (optional)", "আবার কবে ফোন করবেন (না লিখলেও চলে)") }}<input v-model="form.next_date" class="form-control" type="date" :min="today" :required="mode === 'move'" /></label>
      <div class="quick"><button v-for="q in quick" :key="q.days" type="button" class="btn btn-light btn-sm" @click="form.next_date = after(q.days)">{{ q.label }}</button></div>
      <label v-if="form.next_date" class="iv-lab">{{ say("What for (optional)", "কী জন্য (না লিখলেও চলে)") }}<input v-model.trim="form.why" class="form-control" maxlength="500" :placeholder="say('For example: new Eid collection', 'যেমন: ঈদের নতুন কালেকশন')" /></label>
    </form>
    <template #footer><button type="button" class="btn btn-light" @click="$emit('close')">{{ say("Cancel", "বাতিল") }}</button><button type="submit" form="crm-call" class="btn btn-primary" :disabled="busy">{{ say("Save", "সেভ করুন") }}</button></template>
  </pos-dialog>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import ReachButtons from "./ReachButtons.vue";
import { say, send } from "../../AccountManagement/Books/books.js";

/** note: something was talked about · done: the planned call is made · move: a day for a call (a new one without `call`) */
const props = defineProps({ customer: { type: Object, required: true }, mode: { type: String, default: "note" }, call: { type: Object, default: null }, today: { type: String, required: true } });
const emit = defineEmits(["close", "saved"]);
const title = computed(() => ({ note: say("Write a note", "নোট লিখুন"), done: say("Call is done", "কথা হয়েছে"), move: props.call ? say("Another day", "অন্য দিন") : say("Plan a call", "ফোনের দিন ঠিক করুন") })[props.mode]);
const form = reactive({ text: "", next_date: props.mode === "move" && props.call && props.call.date >= props.today ? props.call.date : "", why: props.mode === "move" ? props.call?.why || "" : "" });
const quick = computed(() => [{ days: 1, label: say("Tomorrow", "আগামীকাল") }, { days: 7, label: say("In a week", "এক সপ্তাহ পর") }, { days: 30, label: say("In a month", "এক মাস পর") }]);
const after = (days) => new Date(Date.parse(`${props.today}T00:00:00Z`) + days * 86400000).toISOString().slice(0, 10);
const busy = ref(false);
async function save() {
  if (busy.value) return;
  busy.value = true;
  const next = { next_date: form.next_date || null, why: form.next_date ? form.why || null : null };
  try {
    if (props.mode === "note") await send(`/crm/customers/${props.customer.id}/notes`, { text: form.text, ...next });
    else if (props.call) await send(`/crm/follow-ups/${props.call.id}`, { action: props.mode, text: form.text || null, ...next });
    else await send("/crm/follow-ups", { customer_id: props.customer.id, ...next });
    emit("saved");
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
.who { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; margin: 0 0 16px; color: var(--text-primary); }
.quick { display: flex; flex-wrap: wrap; gap: 8px; margin: -4px 0 16px; }
</style>
