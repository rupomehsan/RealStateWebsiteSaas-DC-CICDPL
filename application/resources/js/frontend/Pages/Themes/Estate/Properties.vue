<template>
  <Shell :title="$t('প্রপার্টি')">
    <PageBar :trail="[{ label: $t('হোম'), href: '/' }, { label: $t('প্রপার্টি') }]" />
    <div class="bz-wrap bz-section tight">
      <h1 class="bz-pagehead">{{ $t("প্রপার্টি") }}</h1>
      <Search full :types="types" :areas="areas" :filters="filters" />
      <div class="es-listbar"><span>{{ $t("{n}টি প্রপার্টি", { n: properties.total }) }}</span>
        <label>{{ $t("সাজান") }} <select class="bz-input" :value="filters.sort || 'new'" @change="sort($event.target.value)"><option value="new">{{ $t("নতুন আগে") }}</option><option value="price-low">{{ $t("কম দাম আগে") }}</option><option value="price-high">{{ $t("বেশি দাম আগে") }}</option><option value="size">{{ $t("বড় সাইজ আগে") }}</option></select></label>
      </div>
      <div v-if="properties.data.length" class="es-grid"><PropertyCard v-for="p in properties.data" :key="p.slug" :p="p" /></div>
      <div v-else class="bz-empty"><span class="bz-empty-ico"><i class="fa-solid fa-building" aria-hidden="true"></i></span><h2>{{ $t("কোনো প্রপার্টি পাওয়া যায়নি") }}</h2><p>{{ $t("ফিল্টার কমিয়ে আবার দেখুন।") }}</p></div>
      <Pager :data="properties" />
    </div>
  </Shell>
</template>

<script setup>
import { router } from "@inertiajs/vue3";
import Shell from "./Components/Shell.vue";
import Search from "./Components/Search.vue";
import PropertyCard from "./Components/PropertyCard.vue";
import PageBar from "../Business/Components/PageBar.vue";
import Pager from "../Business/Components/Pager.vue";

const props = defineProps({ shop: Object, filters: Object, properties: Object, types: Array, areas: Array });
const sort = (value) => router.get("/properties", { ...props.filters, sort: value }, { preserveState: true, preserveScroll: true });
</script>
