<template>
  <page-header :title="title" :subtitle="period">
    <template #actions><span class="no-print"><button type="button" class="btn btn-light btn-sm" :disabled="!ready" @click="print"><i class="fa-solid fa-print" aria-hidden="true"></i> {{ say("Print", "প্রিন্ট") }}</button> <button type="button" class="btn btn-light btn-sm" :disabled="!ready" @click="$emit('file')"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Excel</button></span></template>
  </page-header>
  <p class="on-paper">{{ shop() }}</p>
</template>

<script setup>
import { onBeforeUnmount } from "vue";
import { say, shop } from "./books.js";

defineProps({ title: { type: String, required: true }, period: { type: String, default: "" }, ready: Boolean });
defineEmits(["file"]);
const print = () => window.print();

// paper is white: a panel in the dark look is printed in the light one
const root = document.documentElement;
let look = null;
const before = () => {
  look ??= root.dataset.theme || "light";
  root.dataset.theme = "light";
};
const after = () => {
  if (look) root.dataset.theme = look;
  look = null;
};
window.addEventListener("beforeprint", before);
window.addEventListener("afterprint", after);
onBeforeUnmount(() => {
  after();
  window.removeEventListener("beforeprint", before);
  window.removeEventListener("afterprint", after);
});
</script>
