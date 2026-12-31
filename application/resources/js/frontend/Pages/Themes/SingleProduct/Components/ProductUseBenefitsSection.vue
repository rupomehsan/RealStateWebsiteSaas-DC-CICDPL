<template>
  <section class="pb-section">
    <div class="container">
      <div class="pb-card">
        <div class="pb-head">
          {{ heading }} <span class="pb-head-hl">{{ highlightText }}</span>
        </div>

        <ul class="pb-list">
          <li v-for="(item, i) in benefits" :key="i">
            <i class="pb-check fa-solid fa-circle-check" aria-hidden="true"></i> {{ item }}
          </li>
        </ul>
      </div>
    </div>
  </section>
</template>

<script setup>
import { t } from "../../../../Shared/i18n.js";
import { computed } from 'vue';
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const { productUseBenefits } = storeToRefs(useHomePageStore());

const DEFAULT_HEADING = t('প্রোডাক্ট ব্যবহারের');
const DEFAULT_HIGHLIGHT = t('সুবিধা');

const heading = computed(() => productUseBenefits.value.heading || DEFAULT_HEADING);
const highlightText = computed(() => productUseBenefits.value.highlight_text || DEFAULT_HIGHLIGHT);
const benefits = computed(() => (productUseBenefits.value.items || []).filter(Boolean));
</script>
