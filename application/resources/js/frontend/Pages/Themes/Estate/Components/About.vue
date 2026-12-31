<template>
  <section v-if="$plain(item.description)"><h2>{{ $t("বিস্তারিত") }}</h2><div class="bz-text" v-html="item.description"></div></section>
  <section v-if="item.features.length"><h2>{{ $t("সুবিধা") }}</h2><ul class="es-features"><li v-for="f in item.features" :key="f"><i class="fa-solid fa-check" aria-hidden="true"></i> {{ f }}</li></ul></section>
  <section v-if="item.video"><h2>{{ $t("ভিডিও") }}</h2>
    <iframe v-if="youtubeId(item.video)" class="es-frame" :src="`https://www.youtube-nocookie.com/embed/${youtubeId(item.video)}`" :title="item.title" loading="lazy" allowfullscreen></iframe>
    <a v-else class="bz-btn outline" :href="item.video" target="_blank" rel="noopener"><i class="fa-solid fa-play" aria-hidden="true"></i> {{ $t("ভিডিও দেখুন") }}</a>
  </section>
  <section v-if="item.map || item.address"><h2>{{ $t("ম্যাপ") }}</h2>
    <iframe v-if="embed(item.map)" class="es-frame" :src="item.map" :title="item.title" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
    <template v-else><p v-if="item.address">{{ item.address }}</p><a class="bz-btn outline" :href="item.map || `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(item.address)}`" target="_blank" rel="noopener"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> {{ $t("ম্যাপে দেখুন") }}</a></template>
  </section>
</template>

<script setup>
import { youtubeId } from "../../Business/helpers.js";
import { embed } from "../estate.js";

/** Description, features, video and map: the same on a property and a project page. */
defineProps({ item: { type: Object, required: true } });
</script>
