<template>
  <ul>
    <li v-for="c in list" :key="c.id">
      <div class="row">
        <Link :href="`/category/${c.slug}`" :class="{ on: current === c.slug }" :aria-current="current === c.slug ? 'page' : null">{{ c.category_name }} <em>{{ c.count }}</em></Link>
        <button v-if="kids(c.id).length" type="button" :aria-expanded="isOpen(c)" :aria-label="$t('{name}: সাব-ক্যাটাগরি', { name: c.category_name })" @click="toggled[c.id] = !isOpen(c)"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>
      </div>
      <CategoryTree v-if="kids(c.id).length && isOpen(c)" class="kids" :all="all" :parent="c.id" :current="current" :open="open" />
    </li>
  </ul>
</template>

<script setup>
import { computed, reactive } from "vue";

/** Every category under its parent, to any depth. `open`: sub-categories start unfolded; the branch of the open page always does. */
const props = defineProps({
  all: { type: Array, required: true },
  parent: { type: Number, default: null },
  current: { type: String, default: "" },
  open: Boolean,
});

const kids = (id) => props.all.filter((c) => c.parent_category_id === id);
/* a category whose parent is switched off stands on its own */
const list = computed(() => (props.parent ? kids(props.parent) : props.all.filter((c) => !props.all.some((p) => p.id === c.parent_category_id))));

const holds = (c, depth = 0) => c.slug === props.current || (depth < 10 && kids(c.id).some((k) => holds(k, depth + 1)));
const toggled = reactive({});
const isOpen = (c) => toggled[c.id] ?? (props.open || holds(c));
</script>
