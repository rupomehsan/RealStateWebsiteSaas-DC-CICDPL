<template>
  <section class="pg-section">
    <div class="container">
      <div v-if="tagText" class="pg-tag">{{ tagText }}</div>

      <div class="pg-frame" @touchstart="onTouchStart" @touchend="onTouchEnd">
        <div v-if="productCode" class="pg-code">{{ productCode }}</div>

        <div class="pg-slide" @click="openLightbox(activeIndex)">
          <img
            :src="slides[activeIndex].src"
            :alt="productName"
            class="pg-img"
          />
          <div class="pg-zoom-hint"><i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i> {{ $t("বড় করে দেখুন") }}</div>
        </div>
      </div>

      <div class="pg-dots" v-if="slides.length > 1">
        <button
          v-for="(s, i) in slides"
          :key="i"
          class="pg-dot"
          :class="{ active: i === activeIndex }"
          @click="goTo(i)"
          :aria-label="`${$t('ছবি')} ${i + 1}`"
        ></button>
      </div>
    </div>
    <button type="button" class="pg-cta lp-btn lp-btn--primary lp-btn--lg" @click="store.goToOrder()"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> {{ $t("অর্ডার করুন") }}</button>
    <!-- Lightbox popup -->
    <div v-if="lightboxOpen" class="pg-lightbox" @click.self="closeLightbox">
      <button class="pg-lb-close" @click="closeLightbox" :aria-label="$t('বন্ধ করুন')">
        ✕
      </button>

      <button
        v-if="slides.length > 1"
        class="pg-lb-arrow pg-lb-prev"
        @click="prev"
      >
        ‹
      </button>

      <img
        :src="slides[activeIndex].src"
        :alt="productName"
        class="pg-lb-img"
      />

      <button
        v-if="slides.length > 1"
        class="pg-lb-arrow pg-lb-next"
        @click="next"
      >
        ›
      </button>
    </div>
  </section>
</template>

<script setup>
import { t } from "../../../../Shared/i18n.js";
import { computed, ref } from "vue";
import { storeToRefs } from "pinia";
import { useHomePageStore } from "../Store/index";

const store = useHomePageStore();
const { menu, productGallerySettings, productGalleryItems } = storeToRefs(store);

const product = computed(() => menu.value?.[0] || null);
const productName = computed(() => product.value?.name || t("প্রোডাক্ট"));

const slides = computed(() => {
  // Prefer the admin-managed gallery items — each carries its own image
  // plus a per-slide tag/code overlay.
  if (productGalleryItems.value.length > 0) {
    return productGalleryItems.value.map((it) => ({
      src: it.image,
      tagText: it.tag_text,
      productCode: it.product_code,
    }));
  }

  // Fallback: source slides from the product's own images.
  const real =
    Array.isArray(product.value?.images) && product.value.images.length
      ? product.value.images
      : product.value?.image
        ? [product.value.image]
        : [];

  return real.map((src) => ({ src, tagText: "", productCode: "" }));
});

const activeIndex = ref(0);
const lightboxOpen = ref(false);

const tagText = computed(() => {
  const s = slides.value[activeIndex.value];
  return (s && s.tagText) || productGallerySettings.value.tag_text || "";
});
const productCode = computed(() => {
  const s = slides.value[activeIndex.value];
  return (s && s.productCode) || productGallerySettings.value.product_code || "";
});

function goTo(i) {
  activeIndex.value = i;
}
function next() {
  activeIndex.value = (activeIndex.value + 1) % slides.value.length;
}
function prev() {
  activeIndex.value =
    (activeIndex.value - 1 + slides.value.length) % slides.value.length;
}

function openLightbox(i) {
  activeIndex.value = i;
  lightboxOpen.value = true;
}
function closeLightbox() {
  lightboxOpen.value = false;
}

let touchStartX = 0;
function onTouchStart(e) {
  touchStartX = e.changedTouches[0].clientX;
}
function onTouchEnd(e) {
  const dx = e.changedTouches[0].clientX - touchStartX;
  if (Math.abs(dx) < 40 || slides.value.length < 2) return;
  dx > 0 ? prev() : next();
}
</script>
