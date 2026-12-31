<template>
  <section class="ph-section">
    <div class="container">
      <div class="ph-card">
        <div class="ph-head">{{ heading }}</div>

        <div class="ph-boxes">
          <div class="ph-box" v-for="(pkg, i) in packages" :key="i">
            {{ pkg.size }} <span class="ph-price">{{ pkg.price }}</span>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { t } from "../../../../Shared/i18n.js";
import { computed } from 'vue';
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const { priceHighlight } = storeToRefs(useHomePageStore());

const DEFAULT_HEADING = t('শুধুমাত্র প্রোডাক্টের দাম');

const heading = computed(() => priceHighlight.value.heading || DEFAULT_HEADING);
const packages = computed(() =>
  [priceHighlight.value.package_1, priceHighlight.value.package_2].filter((p) => p && (p.size || p.price)),
);
</script>
