<template>
  <!-- Arrow back to the top of the page: shows after about one screen of scrolling -->
  <transition name="lp-bar">
    <button v-show="visible" type="button" class="lp-totop" :aria-label="$t('পেজের ওপরে যান')" @click="toTop">
      <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
    </button>
  </transition>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const visible = ref(false);
const onScroll = () => { visible.value = window.scrollY > window.innerHeight * 0.8; };

function toTop() {
  const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  window.scrollTo({ top: 0, behavior: calm ? 'auto' : 'smooth' });
}

onMounted(() => {
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
});
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));
</script>
