<template>
  <div v-if="!over" class="bz-offer" :class="{ pic: promo.product_image }" :style="look">
    <div class="copy">
      <img v-if="promo.icon" class="icon" :src="url(promo.icon)" alt="" loading="lazy" />
      <b v-if="promo.title" :style="{ color: hex(promo.title_color) }">{{ promo.title }}</b>
      <h2 v-if="promo.heading" :style="{ color: hex(promo.heading_color) }">{{ promo.heading }}</h2>
      <p v-if="$plain(promo.description)" :style="{ color: hex(promo.description_color) }">{{ $plain(promo.description) }}</p>

      <div v-if="left" class="time" role="timer" :aria-label="$t('অফার শেষ হতে বাকি')">
        <span v-for="part in left" :key="part.name" :style="{ background: hex(promo.time_bg_color), color: hex(promo.time_font_color) }"><strong>{{ part.value }}</strong>{{ part.name }}</span>
      </div>

      <div class="acts">
        <SmartLink v-if="promo.url || promo.btn_text" :href="promo.url" class="bz-btn" :style="{ background: hex(promo.btn_bg_color), borderColor: hex(promo.btn_bg_color), color: hex(promo.btn_text_color) }">{{ promo.btn_text || $t("দেখুন") }}</SmartLink>
        <a v-if="/^https?:/.test(promo.video_url || '')" class="bz-link" :href="promo.video_url" target="_blank" rel="noopener"><i class="fa-solid fa-circle-play" aria-hidden="true"></i> {{ $t("ভিডিও দেখুন") }}</a>
      </div>
    </div>
    <img v-if="promo.product_image" class="product" :src="url(promo.product_image)" :alt="promo.heading || promo.title || ''" loading="lazy" />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { t } from "../../../../Shared/i18n.js";
import SmartLink from "./SmartLink.vue";
import { url } from "../cart.js";
import { hex, inkFor } from "../helpers.js";

/** One Promotional Banner: words, a button and a clock that runs to the end of the offer */
const props = defineProps({ promo: { type: Object, required: true } });

const look = computed(() => {
  const color = hex(props.promo.background_color);
  const image = props.promo.background_image;
  return {
    ...(color && { background: color, color: inkFor(color) }),
    ...(image && { background: `linear-gradient(90deg, rgba(8,8,12,.72), rgba(8,8,12,.25)), url("${url(image)}") center / cover`, color: "#fff" }),
  };
});

const now = ref(Date.now());
const seconds = computed(() => (props.promo.ends ? Math.floor((new Date(props.promo.ends) - now.value) / 1000) : null));
const over = computed(() => seconds.value !== null && seconds.value <= 0);
const left = computed(() => {
  if (!(seconds.value > 0)) return null;
  const two = (n) => String(n).padStart(2, "0");
  const s = seconds.value;
  return [
    { name: t("দিন"), value: two(Math.floor(s / 86400)) },
    { name: t("ঘণ্টা"), value: two(Math.floor(s / 3600) % 24) },
    { name: t("মিনিট"), value: two(Math.floor(s / 60) % 60) },
    { name: t("সেকেন্ড"), value: two(s % 60) },
  ];
});
let timer = null;
onMounted(() => props.promo.ends && (timer = setInterval(() => (now.value = Date.now()), 1000)));
onBeforeUnmount(() => clearInterval(timer));
</script>
