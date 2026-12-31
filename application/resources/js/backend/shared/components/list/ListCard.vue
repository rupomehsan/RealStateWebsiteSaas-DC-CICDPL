<template>
  <div class="card crud-card" :class="{ 'is-plain': plain }">
    <div v-if="hasToolbar" class="crud-toolbar no-print">
      <div v-if="tabs.length" class="segmented" role="tablist" translate="no">
        <button v-for="t in tabs" :key="t.value" type="button" role="tab" class="segmented-item" :class="{ 'is-active': tab === t.value }" :aria-selected="tab === t.value ? 'true' : 'false'" @click="tab !== t.value && $emit('tab', t.value)">
          <i v-if="t.icon" :class="t.icon" aria-hidden="true"></i>{{ word(t.label) }}<span v-if="t.count !== undefined && t.count !== null" class="segmented-count">{{ number(t.count) }}</span>
        </button>
      </div>
      <slot name="toolbar" />
      <div v-if="search !== undefined || reload || $slots.filters" class="crud-toolbar-actions" translate="no">
        <div v-if="search !== undefined" class="search-field">
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
          <input v-model.trim="text" type="text" class="form-control" :placeholder="word(placeholder)" :aria-label="word(placeholder)" autocomplete="off" @input="later" @keydown.enter.prevent="find" @keydown.esc="clear" />
          <button v-if="text" type="button" class="search-clear" :aria-label="word('Clear search')" @click="clear"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <button v-if="reload" type="button" class="btn btn-light btn-icon" :title="word('Reload')" :aria-label="word('Reload')" :disabled="loading" @click="$emit('reload')"><i class="fa-solid fa-rotate-right" :class="{ 'fa-spin': loading }" aria-hidden="true"></i></button>
        <button v-if="$slots.filters" type="button" class="btn btn-light" @click="drawer = true"><i class="fa-solid fa-sliders" aria-hidden="true"></i> {{ word("Filters") }}<span v-if="filters" class="crud-filter-count">{{ filters }}</span></button>
      </div>
    </div>

    <div class="table-responsive table_responsive" :class="{ card_body_fixed_height: page }">
      <table class="table table-hover crud-table">
        <slot />
        <tbody v-if="loading && empty"><tr v-for="n in 6" :key="n" class="crud-skeleton-row"><td colspan="20"><span class="skeleton"></span></td></tr></tbody>
      </table>
      <empty-state v-if="!loading && empty" :icon="icon" :title="empty" :text="hint"><slot name="empty" /></empty-state>
    </div>

    <div v-if="page" class="card-footer crud-footer no-print"><pagination :data="page" :set_page="(n) => (at = n)" :set_paginate="(n) => (size = n)" :get_data="go" /></div>

    <teleport v-if="$slots.filters" to="body">
      <transition name="fade"><div v-if="drawer" class="ui-drawer-backdrop" @click="drawer = false"></div></transition>
      <transition name="drawer">
        <aside v-if="drawer" class="ui-drawer data_filter" role="dialog" aria-modal="true" aria-labelledby="list-filters">
          <header class="ui-drawer-header">
            <div><h2 id="list-filters" class="ui-drawer-title">Filters</h2><p class="ui-drawer-subtitle">Narrow down and sort the list.</p></div>
            <button type="button" class="btn btn-ghost btn-sm btn-icon" aria-label="Close filters" @click="drawer = false"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
          </header>
          <div class="ui-drawer-body"><form id="list-filter-form" class="filter-fields" @submit.prevent="apply"><slot name="filters" /></form></div>
          <footer class="ui-drawer-footer">
            <button type="button" class="btn btn-light" @click="(drawer = false), $emit('reset')"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Reset</button>
            <button type="submit" form="list-filter-form" class="btn btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> Apply filters</button>
          </footer>
        </aside>
      </transition>
    </teleport>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, useSlots, watch } from "vue";
import { t as word } from "../../../plugins/i18n";

/**
 * The list of the generated pages (tabs, search, filter drawer, table, pages) for pages that write their own rows:
 *   <list-card v-bind="list.bind" v-on="list.on" :empty="…"><thead>…</thead><tbody>…</tbody></list-card>
 * Everything is optional; without any of it, it is only the table (reports, tables in a dialog).
 */
const props = defineProps({
  tabs: { type: Array, default: () => [] },                 // { value, label, icon, count }
  tab: { type: [String, Number], default: "" },
  search: { type: String, default: undefined },
  placeholder: { type: String, default: "Search" },
  filters: { type: Number, default: 0 },                    // how many are in use
  reload: Boolean,
  loading: Boolean,
  page: { type: Object, default: null },                    // App\Support\Pager
  empty: { type: String, default: "" },                     // the title when there is no row; leave it out while there are rows
  hint: { type: String, default: "" },
  icon: { type: String, default: undefined },
  plain: Boolean,                                           // inside a dialog or another card
});
const emit = defineEmits(["tab", "search", "reload", "reset", "apply", "page"]);
const slots = useSlots();
const hasToolbar = computed(() => props.tabs.length || props.search !== undefined || props.reload || slots.toolbar || slots.filters);
const number = (n) => new Intl.NumberFormat().format(Number(n) || 0);

const text = ref(props.search || "");
let wait = null;
watch(() => props.search, (now) => { if ((now || "") !== text.value) text.value = now || ""; });
const find = () => {
  clearTimeout(wait);
  emit("search", text.value);
};
const later = () => {
  clearTimeout(wait);
  wait = setTimeout(find, 400);
};
const clear = () => {
  if (!text.value) return;
  text.value = "";
  find();
};

const drawer = ref(false);
const apply = () => {
  drawer.value = false;
  emit("apply");
};
const key = (e) => e.key === "Escape" && (drawer.value = false);
watch(drawer, (open) => document[open ? "addEventListener" : "removeEventListener"]("keydown", key));
onBeforeUnmount(() => {
  clearTimeout(wait);
  document.removeEventListener("keydown", key);
});

let [at, size] = [1, undefined];
const go = () => emit("page", at, size);
</script>

<style scoped>
.crud-toolbar > :last-child:first-child { margin-left: auto; }
.is-plain { margin-bottom: 0; box-shadow: none; }
</style>
