<template>
  <section class="pd-section">
    <div class="container">
      <h2 class="pd-heading">{{ heading }}</h2>
    </div>
    <div class="container pd-inner">
      <div class="pd-image" :class="{ 'pd-image--clickable': productImage }" @click="productImage && (lightboxOpen = true)">
        <img v-if="productImage" :src="productImage" :alt="productName" />
        <span v-else class="pd-emoji">📦</span>
      </div>

      <div class="pd-content">
        <h2 v-if="title" class="pd-title">{{ title }}</h2>
        <ul class="pd-list">
          <li v-for="(feature, i) in productDetailFeatures" :key="i">
            <span class="pd-ic">{{ feature.icon || '✅' }}</span> {{ feature.text }}
          </li>
        </ul>
      </div>
    </div>

    <!-- Lightbox popup -->
    <div v-if="lightboxOpen" class="pg-lightbox" @click.self="lightboxOpen = false">
      <button class="pg-lb-close" @click="lightboxOpen = false" :aria-label="$t('বন্ধ করুন')">✕</button>
      <img :src="productImage" :alt="productName" class="pg-lb-img" />
    </div>
  </section>
</template>

<script setup>
import { t } from "../../../../Shared/i18n.js";
import { computed, ref } from 'vue';
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const { menu, productDetails, productDetailFeatures } = storeToRefs(useHomePageStore());

const product     = computed(() => menu.value?.[0] || null);
const productName = computed(() => product.value?.name || t('প্রোডাক্ট'));

const heading = computed(() => productDetails.value.heading || t('আমাদের প্রোডাক্ট সম্পর্কে জানুন'));
const title   = computed(() => productDetails.value.title || product.value?.name || '');

const productImage = computed(
  () => (productDetails.value.image ? resolveUrl(productDetails.value.image) : '') || product.value?.image || ''
);

const lightboxOpen = ref(false);


function resolveUrl(path) {
  if (!path) return '';
  if (/^https?:\/\//i.test(path)) return path;
  return `${window.location.origin}/${String(path).replace(/^\/+/, '')}`;
}
</script>
