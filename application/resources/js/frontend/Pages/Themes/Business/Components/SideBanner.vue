<template>
  <SmartLink :href="banner.banner_link || banner.button_url" class="bz-side">
    <img :src="url(banner.banner_img)" :alt="banner.title || ''" loading="lazy" />
    <span v-if="banner.title || banner.button_title" class="words">
      <b v-if="banner.title">{{ banner.title }}</b>
      <span v-if="banner.button_title" class="bz-btn sm">{{ banner.button_title }}</span>
    </span>
  </SmartLink>
</template>

<script setup>
import SmartLink from "./SmartLink.vue";
import { url } from "../cart.js";

defineProps({ banner: { type: Object, required: true } });
</script>
