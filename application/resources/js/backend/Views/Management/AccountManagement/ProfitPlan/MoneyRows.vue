<template>
  <div class="mr">
    <div v-for="(row, i) in rows" :key="i">
      <input v-model="row.name" class="form-control" maxlength="100" :placeholder="hint" :aria-label="hint" />
      <input v-model.number="row.amount" type="number" min="0" class="form-control" placeholder="0" :aria-label="`${row.name || hint}: ${say('Amount', 'টাকা')}`" />
      <button type="button" :aria-label="say('Remove', 'বাদ দিন')" @click="rows.splice(i, 1)"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
    <button v-if="rows.length < 60" type="button" class="btn btn-sm btn-light" @click="rows.push({ name: '', amount: '' })">+ {{ say("Add a line", "লাইন যোগ করুন") }}</button>
  </div>
</template>

<script setup>
/** Lines of "what for" and "how much"; the list itself is changed */
defineProps({ rows: { type: Array, required: true }, say: { type: Function, required: true }, hint: { type: String, default: "" } });
</script>

<style scoped>
.mr > div { display: flex; gap: 8px; margin-bottom: 8px; }
.mr input:first-child { flex: 1; min-width: 0; }
.mr input[type="number"] { width: 140px; flex-shrink: 0; }
.mr div button { width: 32px; border: 0; border-radius: 8px; background: none; color: var(--text-tertiary); }
.mr div button:hover { background: rgb(var(--danger-rgb) / 0.12); color: rgb(var(--danger-fg-rgb)); }
</style>
