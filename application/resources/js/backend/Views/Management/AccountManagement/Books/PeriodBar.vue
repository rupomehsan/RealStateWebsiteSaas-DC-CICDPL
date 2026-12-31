<template>
  <div v-if="!single" class="segmented"><button v-for="[title, a, b] in ranges" :key="title" type="button" class="segmented-item" :class="{ 'is-active': a === from && b === to }" :aria-pressed="a === from && b === to" @click="pick(a, b)">{{ title }}</button></div>
  <div class="crud-toolbar-actions">
    <slot />
    <input v-if="!single" :value="from" type="date" class="form-control" :aria-label="say('From', 'কোন দিন থেকে')" @change="pick($event.target.value, to)" />
    <input :value="to" type="date" class="form-control" :aria-label="say('To', 'কোন দিন পর্যন্ত')" @change="pick(from, $event.target.value)" />
  </div>
</template>

<script setup>
import { computed } from "vue";
import { month, now, say } from "./books.js";

/** From one day to another (or only the last day); for the toolbar of a <list-card> */
defineProps({ from: { type: String, default: "" }, to: { type: String, required: true }, single: Boolean });
const emit = defineEmits(["pick"]);
const pick = (from, to) => to && emit("pick", from, to);
const ranges = computed(() => [[say("Today", "আজ"), now(), now()], [say("This month", "এ মাস"), month(0)[0], now()], [say("Last month", "গত মাস"), ...month(1)], [say("This year", "এ বছর"), `${now().slice(0, 4)}-01-01`, now()]]);
</script>
