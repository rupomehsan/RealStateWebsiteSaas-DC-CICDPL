<template>
  <ui-dropdown v-if="shown.length" floating align="end" menu-class="row-actions-menu" class="row-menu">
    <template #trigger="{ open }"><button type="button" class="row-action-btn" :class="{ 'is-open': open }" :aria-label="t('Row actions')" :title="t('Actions')"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></button></template>
    <template v-for="(i, n) in shown" :key="n">
      <div v-if="i.danger && n" class="dropdown-divider"></div>
      <router-link v-if="i.to" :to="i.to" class="dropdown-item"><i :class="i.icon" aria-hidden="true"></i> {{ i.label }}</router-link>
      <button v-else type="button" class="dropdown-item" :class="{ 'is-danger': i.danger }" :disabled="i.disabled" @click="i.run()"><i :class="i.icon" aria-hidden="true"></i> {{ i.label }}</button>
    </template>
  </ui-dropdown>
</template>

<script setup>
import { computed } from "vue";
import { t } from "../../../plugins/i18n";

/** The "…" of a row, as on the generated pages. An item: { label, icon, run | to, danger, disabled }; a false one is left out */
const props = defineProps({ items: { type: Array, required: true } });
const shown = computed(() => props.items.filter(Boolean));
</script>

<style scoped>
.row-menu { display: inline-block; vertical-align: middle; }
</style>
