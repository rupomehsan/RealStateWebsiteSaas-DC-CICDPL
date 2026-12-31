<template>
  <section class="ts-section">
    <div class="container ts-inner">
      <div class="ts-item" v-for="(item, i) in trustStripItems" :key="i">
        <span class="ts-ic">{{ item.icon }}</span> {{ item.text }}
      </div>
    </div>
  </section>
</template>

<script setup>
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const { trustStripItems } = storeToRefs(useHomePageStore());
</script>
