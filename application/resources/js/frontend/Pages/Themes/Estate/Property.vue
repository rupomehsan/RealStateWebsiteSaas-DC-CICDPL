<template>
  <Shell :title="p.title" :description="p.short" :image="p.image || ''" :wa-text="$t('হ্যালো, আমি এই প্রপার্টি সম্পর্কে জানতে চাই: {title}', { title: p.title })">
    <PageBar :trail="[{ label: $t('হোম'), href: '/' }, { label: $t('প্রপার্টি'), href: '/properties' }, { label: p.title }]" />
    <div class="bz-wrap bz-section tight es-detail">
      <div class="es-main">
        <Gallery :images="p.images" :title="p.title" />
        <header class="es-head">
          <div><span class="es-tag static">{{ $t(PURPOSE[p.purpose]) }}</span> <span class="es-tag static state">{{ $t(STATE[p.availability]) }}</span></div>
          <h1>{{ p.title }}</h1>
          <p v-if="p.address || p.location" class="es-place"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ p.address || p.location }}</p>
          <b class="es-price big">{{ price(p.price) }}<small v-if="p.price && p.price_note">{{ p.price_note }}</small></b>
          <p v-if="p.short">{{ p.short }}</p>
          <p v-if="project">{{ $t("প্রজেক্ট:") }} <Link :href="`/projects/${project.slug}`" class="bz-link">{{ project.title }}</Link></p>
        </header>
        <section><h2>{{ $t("এক নজরে") }}</h2><dl class="es-specs"><div v-for="x in facts" :key="x[0]"><dt>{{ $t(x[0]) }}</dt><dd>{{ x[1] }}</dd></div></dl></section>
        <About :item="p" />
      </div>
      <aside class="es-side">
        <div class="es-box"><h2>{{ $t("আগ্রহী? আমাদের লিখুন") }}</h2><p class="bz-muted">{{ $t("আমরা ফোন করে সময় ঠিক করব।") }}</p><InquiryForm :key="p.slug" :property="p.slug" kind="visit" /></div>
        <AgentCard v-if="agent" :a="agent" />
      </aside>
    </div>
    <section v-if="similar.length" class="es-band"><div class="bz-wrap bz-section tight"><SectionTitle :title="$t('মিলে যায় এমন আরও')" left /><div class="es-grid"><PropertyCard v-for="x in similar" :key="x.slug" :p="x" /></div></div></section>
  </Shell>
</template>

<script setup>
import { computed } from "vue";
import Shell from "./Components/Shell.vue";
import Gallery from "./Components/Gallery.vue";
import About from "./Components/About.vue";
import AgentCard from "./Components/AgentCard.vue";
import InquiryForm from "./Components/InquiryForm.vue";
import PropertyCard from "./Components/PropertyCard.vue";
import PageBar from "../Business/Components/PageBar.vue";
import SectionTitle from "../Business/Components/SectionTitle.vue";
import { t } from "../../../Shared/i18n.js";
import { number, price, PURPOSE, STATE } from "./estate.js";

const props = defineProps({ shop: Object, property: Object, agent: Object, project: Object, similar: { type: Array, default: () => [] } });
const p = computed(() => props.property);
const facts = computed(() => [
  ["ধরন", p.value.type], ["সাইজ", p.value.size && `${number(p.value.size)} ${t("বর্গফুট")}`], ["জমি", p.value.land], ["বেডরুম", p.value.beds], ["বাথরুম", p.value.baths], ["বারান্দা", p.value.balconies],
  ["তলা", p.value.floor], ["পার্কিং", p.value.parking], ["কোনমুখী", p.value.facing], ["এলাকা", p.value.location],
].filter(([, v]) => v));
</script>
