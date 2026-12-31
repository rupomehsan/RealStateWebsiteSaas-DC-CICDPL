<template>
  <div v-if="images.length" class="es-gallery">
    <div class="es-stage">
      <img :src="url(images[at])" :alt="title" />
      <template v-if="images.length > 1">
        <button type="button" class="prev" :aria-label="$t('আগের ছবি')" @click="step(-1)"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        <button type="button" class="next" :aria-label="$t('পরের ছবি')" @click="step(1)"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
        <span class="count">{{ at + 1 }} / {{ images.length }}</span>
      </template>
    </div>
    <div v-if="images.length > 1" class="es-thumbs">
      <button v-for="(src, i) in images" :key="src" type="button" :class="{ on: i === at }" :aria-label="$t('ছবি {n}', { n: i + 1 })" @click="at = i"><img :src="url(src)" alt="" loading="lazy" /></button>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from "vue";
import { url } from "../../Business/cart.js";

const props = defineProps({ images: { type: Array, default: () => [] }, title: { type: String, default: "" } });
const at = ref(0);
watch(() => props.images, () => (at.value = 0));
const step = (d) => (at.value = (at.value + d + props.images.length) % props.images.length);
</script>
