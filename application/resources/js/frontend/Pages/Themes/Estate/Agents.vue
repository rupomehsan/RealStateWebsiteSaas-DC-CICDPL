<template>
  <Shell :title="$t('আমাদের টিম')">
    <PageBar :trail="[{ label: $t('হোম'), href: '/' }, { label: $t('আমাদের টিম') }]" />
    <div class="bz-wrap bz-section tight">
      <h1 class="bz-pagehead">{{ $t("আমাদের টিম") }}</h1>
      <div v-if="agents.length" class="es-grid"><AgentCard v-for="a in agents" :key="a.name + a.phone" :a="a" full /></div>
      <div v-else class="bz-empty"><h2>{{ $t("এখনো কেউ যোগ হননি") }}</h2></div>
    </div>
  </Shell>
</template>

<script setup>
import Shell from "./Components/Shell.vue";
import AgentCard from "./Components/AgentCard.vue";
import PageBar from "../Business/Components/PageBar.vue";

defineProps({ shop: Object, agents: { type: Array, default: () => [] } });
</script>
