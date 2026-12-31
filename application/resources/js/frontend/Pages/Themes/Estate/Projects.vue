<template>
  <Shell :title="$t('আমাদের প্রজেক্ট')">
    <PageBar :trail="[{ label: $t('হোম'), href: '/' }, { label: $t('প্রজেক্ট') }]" />
    <div class="bz-wrap bz-section tight">
      <h1 class="bz-pagehead">{{ $t("আমাদের প্রজেক্ট") }}</h1>
      <div v-if="stages.length > 1" class="bz-tabs"><button type="button" :class="{ on: !stage }" @click="stage = ''">{{ $t("সব") }}</button><button v-for="s in stages" :key="s" type="button" :class="{ on: stage === s }" @click="stage = s">{{ $t(STAGE[s]) }}</button></div>
      <div v-if="shown.length" class="es-grid"><ProjectCard v-for="p in shown" :key="p.slug" :p="p" /></div>
      <div v-else class="bz-empty"><h2>{{ $t("এখনো কোনো প্রজেক্ট নেই") }}</h2></div>
    </div>
  </Shell>
</template>

<script setup>
import { computed, ref } from "vue";
import Shell from "./Components/Shell.vue";
import ProjectCard from "./Components/ProjectCard.vue";
import PageBar from "../Business/Components/PageBar.vue";
import { STAGE } from "./estate.js";

const props = defineProps({ shop: Object, projects: { type: Array, default: () => [] } });
const stage = ref("");
const stages = computed(() => Object.keys(STAGE).filter((s) => props.projects.some((p) => p.stage === s)));
const shown = computed(() => props.projects.filter((p) => !stage.value || p.stage === stage.value));
</script>
