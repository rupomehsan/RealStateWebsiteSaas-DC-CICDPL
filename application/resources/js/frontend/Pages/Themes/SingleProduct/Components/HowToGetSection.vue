<template>
  <section class="hg-section">
    <div class="container">
      <h2 class="hg-title">{{ title }}</h2>

      <div class="hg-steps">
        <template v-for="(step, i) in steps" :key="i">
          <div class="hg-step">
            <div class="hg-circle">{{ step.num }}</div>
            <div class="hg-step-title">{{ step.title }}</div>
            <div class="hg-step-desc">{{ step.desc }}</div>
          </div>
          <div v-if="i < steps.length - 1" class="hg-arrow">→</div>
        </template>
      </div>
    </div>
  </section>
</template>

<script setup>
import { t } from "../../../../Shared/i18n.js";
import { computed } from 'vue';
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const { howToGet } = storeToRefs(useHomePageStore());

const DEFAULT_TITLE = t('কিভাবে পাবেন?');

const title = computed(() => howToGet.value.title || DEFAULT_TITLE);
const steps = computed(() => (howToGet.value.steps || []).map((s) => ({ num: s.num, title: s.title, desc: s.description })));
</script>
