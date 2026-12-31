<template>
  <form class="es-search" :class="{ full }" role="search" @submit.prevent="go">
    <label v-if="full">{{ $t("নাম বা এলাকা") }}<input v-model.trim="f.q" class="bz-input" type="search" maxlength="100" /></label>
    <label>{{ $t("কী খুঁজছেন") }}<select v-model="f.purpose" class="bz-input"><option value="">{{ $t("সব") }}</option><option value="sale">{{ $t("কিনতে চাই") }}</option><option value="rent">{{ $t("ভাড়া নিতে চাই") }}</option></select></label>
    <label>{{ $t("ধরন") }}<select v-model="f.type" class="bz-input"><option value="">{{ $t("সব ধরন") }}</option><option v-for="x in types" :key="x.slug" :value="x.slug">{{ x.name }}</option></select></label>
    <label>{{ $t("এলাকা") }}<select v-model="f.area" class="bz-input"><option value="">{{ $t("সব এলাকা") }}</option><option v-for="x in areas" :key="x" :value="x">{{ x }}</option></select></label>
    <label>{{ $t("বেডরুম") }}<select v-model="f.beds" class="bz-input"><option value="">{{ $t("যেকোনো") }}</option><option v-for="n in 5" :key="n" :value="String(n)">{{ n }}+</option></select></label>
    <template v-if="full">
      <label>{{ $t("সর্বনিম্ন দাম") }}<input v-model="f.min" class="bz-input" type="number" min="0" /></label>
      <label>{{ $t("সর্বোচ্চ দাম") }}<input v-model="f.max" class="bz-input" type="number" min="0" /></label>
    </template>
    <button class="bz-btn"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> {{ $t("খুঁজুন") }}</button>
    <Link v-if="full && Object.keys(filters).length" href="/properties" class="bz-link">{{ $t("ফিল্টার মুছুন") }}</Link>
  </form>
</template>

<script setup>
import { reactive, watch } from "vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({ types: { type: Array, default: () => [] }, areas: { type: Array, default: () => [] }, filters: { type: Object, default: () => ({}) }, full: Boolean });
const blank = { q: "", purpose: "", type: "", area: "", beds: "", min: "", max: "" };
const f = reactive({ ...blank });
watch(() => props.filters, (now) => Object.keys(blank).forEach((k) => (f[k] = String(now?.[k] ?? ""))), { immediate: true });

const go = () => {
  const asked = { ...f, sort: props.filters?.sort || "" };
  router.get("/properties", Object.fromEntries(Object.entries(asked).filter(([, v]) => v !== "" && v !== null)), { preserveState: true });
};
</script>
