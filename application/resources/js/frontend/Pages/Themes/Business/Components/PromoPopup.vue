<template>
  <Teleport to="body">
    <div v-if="open" class="theme-business bz-pop" :style="colors" role="dialog" aria-modal="true" :aria-label="promo.heading || $t('অফার')" @click.self="close">
      <div class="box">
        <button ref="closer" type="button" class="x" :aria-label="$t('বন্ধ করুন')" @click="close"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        <!-- a picture is a finished design: only the picture, a click opens the link -->
        <SmartLink v-if="promo.background_image && promo.url" :href="promo.url" @click="close"><img :src="url(promo.background_image)" :alt="promo.heading || ''" /></SmartLink>
        <img v-else-if="promo.background_image" :src="url(promo.background_image)" :alt="promo.heading || ''" />
        <div v-else @click="$event.target.closest('a') && close()"><PromoStrip :promo="promo" /></div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import PromoStrip from "./PromoStrip.vue";
import SmartLink from "./SmartLink.vue";
import { url } from "../cart.js";

/** The promotional banner that opens as a window, once per visit; a new banner is shown again */
const props = defineProps({ promo: { type: Object, required: true }, colors: { type: Object, default: () => ({}) } });
const open = ref(false);
const closer = ref(null);
const KEY = "promo_popup_seen";
let timer = null;

const seen = () => {
  try {
    return sessionStorage.getItem(KEY) === String(props.promo.id);
  } catch {
    return false;
  }
};
const lock = (on) => document.documentElement.classList.toggle("bz-lock", on);
const onKey = (e) => e.key === "Escape" && close();

function show() {
  if (props.promo.ends && new Date(props.promo.ends) <= new Date()) return;
  open.value = true;
  lock(true);
  window.addEventListener("keydown", onKey);
  nextTick(() => closer.value?.focus({ preventScroll: true }));
  try {
    sessionStorage.setItem(KEY, String(props.promo.id));
  } catch {
    /* private mode */
  }
}
function close() {
  if (!open.value) return;
  open.value = false;
  lock(false);
  window.removeEventListener("keydown", onKey);
}

onMounted(() => {
  if (seen()) return;
  // the page first, then the offer; a picture is loaded before the window opens, so it never opens empty
  timer = setTimeout(() => {
    if (!props.promo.background_image) return show();
    const image = new Image();
    image.onload = () => timer && show();
    image.src = url(props.promo.background_image);
  }, 1000);
});
onBeforeUnmount(() => {
  clearTimeout(timer);
  timer = null;
  close();
});
</script>
