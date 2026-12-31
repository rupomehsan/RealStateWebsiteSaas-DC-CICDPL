<template>
  <Shell :title="p.title" :description="p.short" :image="p.image || ''">
    <PageBar :trail="[{ label: $t('হোম'), href: '/' }, { label: $t('প্রজেক্ট'), href: '/projects' }, { label: p.title }]" />
    <div class="bz-wrap bz-section tight es-detail">
      <div class="es-main">
        <Gallery :images="p.images" :title="p.title" />
        <header class="es-head">
          <div><span class="es-tag static">{{ $t(STAGE[p.stage]) }}</span></div>
          <h1>{{ p.title }}</h1>
          <p v-if="p.address || p.location" class="es-place"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ p.address || p.location }}</p>
          <b v-if="p.price" class="es-price big"><small>{{ $t("শুরু") }}</small> {{ price(p.price) }}</b>
          <p v-if="p.short">{{ p.short }}</p>
          <a v-if="p.brochure" class="bz-btn outline" :href="url(p.brochure)" target="_blank" rel="noopener"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i> {{ $t("ব্রোশিউর নামান") }}</a>
        </header>
        <section v-if="facts.length"><h2>{{ $t("এক নজরে") }}</h2><dl class="es-specs"><div v-for="x in facts" :key="x[0]"><dt>{{ $t(x[0]) }}</dt><dd>{{ x[1] }}</dd></div></dl></section>
        <About :item="p" />
      </div>
      <aside class="es-side"><div class="es-box"><h2>{{ $t("আগ্রহী? আমাদের লিখুন") }}</h2><p class="bz-muted">{{ $t("আমরা ফোন করে সময় ঠিক করব।") }}</p><InquiryForm :project="p.slug" kind="visit" /></div></aside>
    </div>
    <section v-if="properties.length" class="es-band"><div class="bz-wrap bz-section tight"><SectionTitle :title="$t('এই প্রজেক্টের প্রপার্টি')" left /><div class="es-grid"><PropertyCard v-for="x in properties" :key="x.slug" :p="x" /></div></div></section>
  </Shell>
</template>

<script setup>
import { computed } from "vue";
import Shell from "./Components/Shell.vue";
import Gallery from "./Components/Gallery.vue";
import About from "./Components/About.vue";
import InquiryForm from "./Components/InquiryForm.vue";
import PropertyCard from "./Components/PropertyCard.vue";
import PageBar from "../Business/Components/PageBar.vue";
import SectionTitle from "../Business/Components/SectionTitle.vue";
import { url } from "../Business/cart.js";
import { month, price, STAGE } from "./estate.js";

const props = defineProps({ shop: Object, project: Object, properties: { type: Array, default: () => [] } });
const p = computed(() => props.project);
const facts = computed(() => [["ইউনিট", p.value.units], ["মোট তলা", p.value.floors], ["জমি", p.value.land], ["হস্তান্তর", month(p.value.handover)], ["এলাকা", p.value.location]].filter(([, v]) => v));
</script>
