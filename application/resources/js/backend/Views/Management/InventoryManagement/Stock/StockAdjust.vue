<template>
  <pos-dialog :title="`Correct the stock`" @close="$emit('close')">
    <p class="iv-what"><b>{{ thing.name }}</b><br />Now: {{ stock_text(thing.stock) }}</p>
    <label class="iv-lab">What happened
      <select v-model="form.reason" class="form-control" data-first>
        <option value="count">Counted again (set the number)</option><option value="damage">Damaged</option><option value="lost">Lost</option><option value="found">Found</option>
      </select>
    </label>
    <label class="iv-lab">{{ form.reason === "count" ? "How many are there" : "How many pieces" }}<input v-model.number="form.quantity" type="number" min="0" step="1" class="form-control" @keydown.enter.prevent="save" /></label>
    <label class="iv-lab">Note (optional)<input v-model.trim="form.note" type="text" maxlength="500" class="form-control" @keydown.enter.prevent="save" /></label>
    <p v-if="after !== null">New stock: <b>{{ after }}</b></p>
    <template #footer>
      <button type="button" class="btn btn-light" @click="$emit('close')">Cancel</button>
      <button type="button" class="btn btn-primary" :disabled="busy || form.quantity === '' || (after !== null && after < 0)" @click="save">Save</button>
    </template>
  </pos-dialog>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import PosDialog from "../../Pos/PosDialog.vue";
import { send, stock_text } from "./inventory.js";

const props = defineProps({ thing: { type: Object, required: true } });
const emit = defineEmits(["close", "saved"]);
const form = reactive({ reason: "count", quantity: "", note: "" });
const busy = ref(false);
const after = computed(() => (form.quantity === "" ? null : form.reason === "count" ? form.quantity : (props.thing.stock ?? 0) + (form.reason === "found" ? 1 : -1) * form.quantity));

async function save() {
  if (busy.value || form.quantity === "") return;
  busy.value = true;
  try {
    await send("adjust", { product_id: props.thing.product_id, variant_id: props.thing.variant_id, ...form });
    window.s_alert("Saved");
    emit("saved");
  } catch {
    /* the message is on the screen */
  } finally {
    busy.value = false;
  }
}
</script>
