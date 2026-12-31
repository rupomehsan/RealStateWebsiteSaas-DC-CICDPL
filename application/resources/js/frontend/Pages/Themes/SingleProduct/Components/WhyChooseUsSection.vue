<template>
  <section class="wc-section">
    <div class="container">
      <h2 class="wc-title">{{ $t("কেন আমাদের প্রোডাক্ট বেছে নেবেন?") }}</h2>

      <div class="wc-cards">
        <div class="wc-card" v-for="(item, i) in benefitCards" :key="i">
          <span class="wc-ic">{{ item.icon }}</span>
          <div class="wc-card-title">{{ item.title }}</div>
          <div class="wc-card-desc">{{ $plain(item.desc) }}</div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const { benefitCards } = storeToRefs(useHomePageStore());
</script>
