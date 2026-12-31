<template>
  <div class="pd" role="dialog" aria-modal="true" :aria-label="title" @click.self="$emit('close')" @keydown.esc.stop="$emit('close')">
    <div ref="box" class="pd-box" :class="{ wide }" tabindex="-1">
      <header>
        <h2>{{ title }}</h2>
        <button type="button" class="pd-x" aria-label="Close" @click="$emit('close')"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
      </header>
      <div class="pd-body"><slot /></div>
      <footer v-if="$slots.footer"><slot name="footer" /></footer>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from "vue";

defineProps({ title: { type: String, required: true }, wide: Boolean });
defineEmits(["close"]);
const box = ref(null);
onMounted(() => (box.value.querySelector("[data-first]") || box.value).focus());
</script>

<style scoped>
.pd { position: fixed; inset: 0; z-index: 1060; display: grid; place-items: center; padding: 16px; background: var(--overlay); }
.pd-box { display: flex; flex-direction: column; width: min(460px, 100%); max-height: calc(100vh - 32px); border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--surface-elevated); box-shadow: var(--shadow-xl); outline: 0; }
.pd-box.wide { width: min(980px, 100%); }
header { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-bottom: 1px solid var(--border); }
h2 { margin: 0; font-size: 1.05rem; font-weight: 600; color: var(--text-primary); }
.pd-x { width: 32px; height: 32px; border: 0; border-radius: 8px; background: none; color: var(--text-secondary); }
.pd-x:hover { background: var(--bg-hover); }
.pd-body { overflow: auto; padding: 20px; }
footer { display: flex; justify-content: flex-end; gap: 10px; padding: 14px 20px; border-top: 1px solid var(--border); }
</style>
