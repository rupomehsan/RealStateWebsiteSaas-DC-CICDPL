<template>
  <section class="ag-section">
    <div class="container">
      <div class="ag-grid">
        <div class="ag-item" v-for="(stat, i) in atAGlanceStats" :key="i">
          <div class="ag-num">{{ stat.value }}</div>
          <div class="ag-label">{{ stat.label }}</div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const { atAGlanceStats } = storeToRefs(useHomePageStore());
</script>
