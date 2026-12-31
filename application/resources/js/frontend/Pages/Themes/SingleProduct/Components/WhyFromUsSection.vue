<template>
  <section class="wf-section">
    <div class="container">
      <div class="wf-card">
        <h2 class="wf-title">{{ data.title }}</h2>

        <ul class="wf-list">
          <li v-for="(item, i) in data.items" :key="i">
            <i class="wf-check fa-solid fa-circle-check" aria-hidden="true"></i> {{ item }}
          </li>
        </ul>

        <div v-if="data.pill_1_text" class="wf-pill">{{ data.pill_1_text }}</div>
        <div v-if="data.pill_2_text || data.pill_2_highlight" class="wf-pill">
          {{ data.pill_2_text }} <span class="wf-pill-hl">{{ data.pill_2_highlight }}</span>
        </div>

        <a :href="data.cta_link" class="wf-cta lp-btn lp-btn--primary lp-btn--lg" @click="onCta">{{ data.cta_text }}</a>

        <p class="wf-note">{{ data.note_text }}</p>
      </div>
    </div>
  </section>
</template>

<script setup>
import { t } from "../../../../Shared/i18n.js";
import { computed } from 'vue';
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const store = useHomePageStore();
const { whyFromUs } = storeToRefs(store);

// A link to the form on this page goes through goToOrder (scroll + Pixel); others open normally
function onCta(e) {
  const link = String(data.value.cta_link || '');
  if (!link || link.startsWith('#')) {
    e.preventDefault();
    store.goToOrder();
  }
}

const DEFAULTS = {
  title: t('কেন আমাদের কাছ থেকে নিবেন?'),
  cta_text: t('🖐 অর্ডার করুন'),
  cta_link: '#orderForm',
  note_text: t('অর্ডার করতে নিচের ফর্মে আপনার নাম, পূর্ণ ঠিকানা এবং মোবাইল নাম্বার লিখুন।'),
};

const data = computed(() => ({
  ...DEFAULTS,
  ...whyFromUs.value,
  items: (whyFromUs.value.items || []).filter(Boolean),
}));
</script>
