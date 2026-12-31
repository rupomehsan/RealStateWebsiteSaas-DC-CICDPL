<template>
  <Shell :title="$t('যোগাযোগ')">
    <PageBar :trail="[{ label: $t('হোম'), href: '/' }, { label: $t('যোগাযোগ') }]" />
    <div class="bz-wrap bz-section tight es-detail">
      <div class="es-main">
        <h1 class="bz-pagehead">{{ $t("যোগাযোগ") }}</h1>
        <p>{{ $t("প্রশ্ন আছে? ফোন করুন বা লিখুন।") }}</p>
        <dl class="es-specs">
          <div v-if="s.phone"><dt>{{ $t("ফোন") }}</dt><dd><a :href="`tel:${tel(String(s.phone).split(/[,/;|]/)[0])}`">{{ s.phone }}</a></dd></div>
          <div v-if="s.email"><dt>{{ $t("ইমেইল") }}</dt><dd><a :href="`mailto:${s.email}`">{{ s.email }}</a></dd></div>
          <div v-if="s.address"><dt>{{ $t("ঠিকানা") }}</dt><dd>{{ s.address }}</dd></div>
          <div v-if="s.hours"><dt>{{ $t("সময়") }}</dt><dd>{{ s.hours }}</dd></div>
        </dl>
      </div>
      <aside class="es-side"><div class="es-box"><h2>{{ $t("আমাদের জানান") }}</h2><InquiryForm /></div></aside>
    </div>
  </Shell>
</template>

<script setup>
import { computed } from "vue";
import Shell from "./Components/Shell.vue";
import InquiryForm from "./Components/InquiryForm.vue";
import PageBar from "../Business/Components/PageBar.vue";
import { tel } from "./estate.js";

const props = defineProps({ shop: Object });
const s = computed(() => props.shop.settings || {});
</script>
