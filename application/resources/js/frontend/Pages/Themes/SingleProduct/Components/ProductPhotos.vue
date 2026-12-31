<template>
  <!-- All photos of one product, over the page: swipe, arrows, small pictures below. Esc or a click outside closes it. -->
  <dialog ref="box" class="lp-photos" :aria-label="name" @click="closeOutside" @close="images = []" @keydown.left.prevent="go(index - 1)" @keydown.right.prevent="go(index + 1)">
    <div class="lp-photos-bar">
      <b>{{ name }}</b>
      <span v-if="images.length > 1">{{ bn(index + 1) }}/{{ bn(images.length) }}</span>
      <button type="button" :aria-label="$t('বন্ধ করুন')" @click="box.close()"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
    <div class="lp-photos-main">
      <div ref="strip" class="lp-photos-strip" @scroll.passive="onScroll">
        <div v-for="(src, i) in images" :key="i" class="lp-photos-slide"><img :src="src" :alt="`${name} ${bn(i + 1)}`" /></div>
      </div>
      <template v-if="images.length > 1">
        <button type="button" class="lp-photos-arrow is-prev" :aria-label="$t('আগের ছবি')" @click="go(index - 1)"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        <button type="button" class="lp-photos-arrow is-next" :aria-label="$t('পরের ছবি')" @click="go(index + 1)"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
      </template>
    </div>
    <div v-if="images.length > 1" class="lp-photos-thumbs">
      <button v-for="(src, i) in images" :key="i" type="button" :class="{ active: i === index }" :aria-label="`${$t('ছবি')} ${bn(i + 1)}`" :aria-current="i === index" @click="go(i)"><img :src="src" alt="" /></button>
    </div>
  </dialog>
</template>

<script setup>
import { localDigits as bn } from "../../../../Shared/i18n.js";
import { nextTick, ref } from "vue";

const box = ref(null);
const strip = ref(null);
const name = ref("");
const images = ref([]);
const index = ref(0);

async function show(item) {
  name.value = item.name;
  images.value = item.images;
  index.value = 0;
  await nextTick();
  box.value.showModal();
  strip.value.scrollLeft = 0;
}
defineExpose({ show });

function go(to) {
  const count = images.value.length;
  index.value = (to + count) % count;
  strip.value.scrollTo({ left: index.value * strip.value.clientWidth });
}
const onScroll = () => {
  if (strip.value?.clientWidth) index.value = Math.round(strip.value.scrollLeft / strip.value.clientWidth);
};
const closeOutside = (e) => {
  if (e.target === box.value || e.target.classList.contains("lp-photos-slide")) box.value.close();
};

</script>
