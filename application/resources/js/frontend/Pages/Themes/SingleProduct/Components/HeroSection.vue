<template>
  <!-- Video first, whole and with nothing over it (a YouTube link or an .mp4/.webm link); name, price and button stand below -->
  <section v-if="youtubeId || fileUrl" class="lp-vh" :class="{ 'lp-vh--yt': youtubeId, 'lp-vh--short': isShort }">
    <div class="lp-vh-stage" :style="{ '--ar': ratio }">
    <div ref="mediaEl" class="lp-vh-media" aria-hidden="true">
      <img v-if="poster" class="lp-vh-poster" :class="{ 'is-blurred': youtubeId && fitted && !zooming }" :src="poster" alt="" @load="checkPoster" @error="smallPoster = true" />
      <div v-if="youtubeId" class="lp-vh-frame" :class="{ 'is-fitted': fitted, 'is-shown': shown }" :style="boxStyle">
        <iframe
          ref="frameEl"
          :key="frameKey"
          :style="frameStyle"
          @load="listen"
          :src="`https://www.youtube.com/embed/${youtubeId}?autoplay=1&mute=1&loop=1&playlist=${youtubeId}&controls=0&rel=0&modestbranding=1&playsinline=1&enablejsapi=1`"
          title="Product video"
          tabindex="-1"
          frameborder="0"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
        ></iframe>
      </div>
      <video
        v-else
        ref="videoEl"
        class="lp-vh-file"
        :src="fileUrl"
        :poster="poster || undefined"
        :autoplay="!calm"
        muted
        loop
        playsinline
        preload="auto"
        @loadedmetadata="fileRatio = $event.target.videoWidth / $event.target.videoHeight || 0"
        @play="playing = true"
        @pause="playing = false"
      ></video>
    </div>

    <div class="lp-vh-tools">
      <button type="button" :aria-label="playing ? $t('ভিডিও থামান') : $t('ভিডিও চালান')" @click="togglePlay">
        <i :class="playing ? 'fa-solid fa-pause' : 'fa-solid fa-play'" aria-hidden="true"></i>
      </button>
      <button type="button" :aria-label="muted ? $t('শব্দ চালু করুন') : $t('শব্দ বন্ধ করুন')" @click="toggleSound">
        <i :class="muted ? 'fa-solid fa-volume-xmark' : 'fa-solid fa-volume-high'" aria-hidden="true"></i>
      </button>
    </div>
    </div>

    <div class="container lp-vh-copy">
      <h1 class="lp-vh-title">{{ hero.heading || product?.name || siteData.name }}</h1>
      <p v-if="hero.subheading" class="lp-vh-sub">{{ hero.subheading }}</p>
      <p v-if="heroDescText" class="lp-vh-desc">{{ heroDescText }}</p>
      <div v-if="product" class="lp-price">
        <span class="lp-price-now">৳{{ bn(product.price) }}</span>
        <span v-if="product.oldPrice" class="lp-price-old">৳{{ bn(product.oldPrice) }}</span>
        <span v-if="discountPct" class="lp-price-save">{{ bn(discountPct) }}{{ $t("% ছাড়") }}</span>
      </div>
      <div class="lp-hero-ctas">
        <button type="button" class="lp-btn lp-btn--primary lp-btn--lg" @click="store.goToOrder()">
          <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> {{ $t("এখনই অর্ডার করুন") }}
        </button>
        <button v-if="canWhatsApp" type="button" class="lp-btn lp-btn--ghost lp-btn--lg" @click="store.openWhatsApp()">
          <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp
        </button>
      </div>
      <ul class="lp-hero-assure">
        <li><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i> {{ $t("ক্যাশ অন ডেলিভারি") }}</li>
        <li><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> {{ $t("সারা দেশে ডেলিভারি") }}</li>
        <li><i class="fa-solid fa-box-open" aria-hidden="true"></i> {{ $t("দেখে নিয়ে টাকা দিন") }}</li>
      </ul>
    </div>
  </section>

  <section v-else class="lp-hero">
    <div class="container lp-hero-grid" :class="{ 'lp-hero-grid--plain': !visual }">
      <!-- Visual: product photo or hero image -->
      <div v-if="visual" class="lp-hero-media">
        <div class="lp-hero-photo">
          <img :src="visual" :alt="product?.name || hero.heading || siteData.name" fetchpriority="high" />
          <span v-if="discountPct" class="lp-hero-sticker">
            <b>{{ bn(discountPct) }}%</b><small>{{ $t("ছাড়") }}</small>
          </span>
        </div>
      </div>

      <!-- Copy -->
      <div class="lp-hero-copy">
        <span v-if="siteData.shortDescription" class="lp-eyebrow">{{ siteData.shortDescription }}</span>

        <h1 class="lp-hero-title">
          <template v-if="hero.heading">{{ hero.heading }}</template>
          <template v-else>{{ product?.name || siteData.name }}</template>
          <span v-if="hero.subheading" class="lp-hero-accent">{{ hero.subheading }}</span>
        </h1>

        <p v-if="heroDescText" class="lp-hero-desc">{{ heroDescText }}</p>

        <ul v-if="heroBadges.length" class="lp-hero-points">
          <li v-for="(line, i) in heroBadges" :key="i">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>{{ line }}</span>
          </li>
        </ul>

        <div v-if="rating.avg" class="lp-hero-rating">
          <span class="lp-stars" :aria-label="`${rating.avg} / 5`">
            <i v-for="n in 5" :key="n" :class="n <= Math.round(rating.avg) ? 'fa-solid fa-star' : 'fa-regular fa-star'" aria-hidden="true"></i>
          </span>
          <span><b>{{ bn(rating.avg) }}</b> · {{ bn(rating.count) }}{{ $t("+ ক্রেতার রিভিউ") }}</span>
        </div>

        <div v-if="product" class="lp-price">
          <span class="lp-price-now">৳{{ bn(product.price) }}</span>
          <span v-if="product.oldPrice" class="lp-price-old">৳{{ bn(product.oldPrice) }}</span>
          <span v-if="discountPct" class="lp-price-save">৳{{ bn(product.oldPrice - product.price) }} {{ $t("সাশ্রয়") }}</span>
        </div>

        <div class="lp-hero-ctas">
          <button type="button" class="lp-btn lp-btn--primary lp-btn--lg" @click="store.goToOrder()">
            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> {{ $t("এখনই অর্ডার করুন") }}
          </button>
          <button v-if="canWhatsApp" type="button" class="lp-btn lp-btn--ghost lp-btn--lg" @click="store.openWhatsApp()">
            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp
          </button>
        </div>

        <ul class="lp-hero-assure">
          <li><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i> {{ $t("ক্যাশ অন ডেলিভারি") }}</li>
          <li><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> {{ $t("সারা দেশে ডেলিভারি") }}</li>
          <li><i class="fa-solid fa-box-open" aria-hidden="true"></i> {{ $t("দেখে নিয়ে টাকা দিন") }}</li>
        </ul>
      </div>
    </div>
  </section>
</template>

<script setup>
import { localDigits as bn } from "../../../../Shared/i18n.js";
import { computed, nextTick, ref, watch, onMounted, onBeforeUnmount } from 'vue';
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

/*
 * Some browser modes - e.g. the phone preview of Chrome's developer tools with a pixel ratio the
 * screen does not have - draw cross-origin frames, and so the YouTube player, at only 1/N of their box
 * (N is about the pixel ratio) and never wider than about 1.3 x the screen width. The page cannot change
 * that, but it can work with it: a tiny hidden test frame (public/yt-probe.html) reports its own width,
 * which tells us N. If N > 1 we make the video box as large as can be drawn correctly (centered) and give
 * the player a frame N times bigger, so it plays - automatically, inside the page - and fills its box.
 * On real phones and desktops N is 1 and nothing here changes anything.
 */
const mediaEl = ref(null);
const frameScale = ref(1);
const boxWidth = ref(0);
const frameKey = ref(0);
const MAX_DRAWN = 1.28; // frames are never drawn wider than ~1.3 x the screen width (px); keep a margin
const fitted = computed(() => frameScale.value > 1.15);

let started = false;
let resizeTimer = null;
let seen = { dpr: 0 };

function measureFrameScale() {
  return new Promise((resolve) => {
    const SIZE = 400;
    const probe = document.createElement('iframe');
    let width = 0;
    const onMessage = (e) => {
      // the probe reports several times; the last report is the one that counts
      if (e.source === probe.contentWindow && e.data && e.data.k === 'yt-probe' && e.data.w > 0) width = e.data.w;
    };
    probe.setAttribute('sandbox', 'allow-scripts');
    probe.setAttribute('aria-hidden', 'true');
    probe.tabIndex = -1;
    probe.style.cssText = `position:absolute;left:-9999px;top:0;width:${SIZE}px;height:20px;border:0;visibility:hidden`;
    probe.src = '/yt-probe.html';
    window.addEventListener('message', onMessage);
    document.body.appendChild(probe);
    setTimeout(() => {
      window.removeEventListener('message', onMessage);
      probe.remove();
      resolve(width > 0 ? Math.max(1, SIZE / width) : 1); // no answer: assume frames are fine
    }, 1700);
  });
}

function layout() {
  if (!fitted.value) return;
  const room = mediaEl.value?.clientWidth || window.innerWidth - 40;
  const next = Math.max(160, Math.min(room, Math.floor((MAX_DRAWN * window.innerWidth) / frameScale.value)));
  if (Math.abs(next - boxWidth.value) > boxWidth.value * 0.08) frameKey.value++; // size changed a lot: restart the player
  boxWidth.value = next;
}

async function checkFrames() {
  seen = { dpr: window.devicePixelRatio };
  const measured = await measureFrameScale();
  const next = measured > 1.15 ? Math.round(measured * 100) / 100 : 1;
  const wasFitted = fitted.value;
  const changed = Math.abs(next - frameScale.value) > 0.05;
  frameScale.value = next;
  layout();
  if (changed || fitted.value !== wasFitted) frameKey.value++; // draw the player again at its new size
}

function onResize() {
  clearTimeout(resizeTimer);
  resizeTimer = setTimeout(() => {
    if (window.devicePixelRatio !== seen.dpr) checkFrames(); // device or zoom changed: measure again
    else layout();
  }, 400);
}

function start() {
  if (started || typeof window === 'undefined') return;
  started = true;
  window.addEventListener('resize', onResize);
  checkFrames();
}

onMounted(() => { if (youtubeId.value) start(); });

/*
 * In that preview mode the player can only be drawn small, and enlarging it with CSS cuts it off. What does work: a view
 * transition of the video area that is held open. The browser then shows a live picture of the small player, and that
 * picture can be stretched over the whole area (rules: ::view-transition in Landing.css). Without support: the small player.
 */
const zooming = ref(false);
let transition = null;
let zoomTimer = null;
let gone = false;

function placeZoom() {
  const el = mediaEl.value;
  if (!el) return;
  const w = el.clientWidth;
  const h = el.clientHeight;
  // a Shorts video stands in the middle of the 16:9 player: make that middle part fill the area
  const height = isShort.value ? Math.max(h, (w * 16) / 9) : Math.max(h, (w * 9) / 16);
  const width = (height * 16) / 9;
  for (const [k, v] of Object.entries({ w: width, h: height, x: (w - width) / 2, y: (h - height) / 2 })) el.style.setProperty(`--zoom-${k}`, `${v}px`);
}
function zoom() {
  const el = mediaEl.value;
  if (gone || transition || !el || !youtubeId.value || !fitted.value || document.hidden || !el.startViewTransition) return;
  placeZoom();
  const t = el.startViewTransition(() => {});
  if (!t.waitUntil) return t.skipTransition();
  transition = t;
  t.waitUntil(new Promise(() => {})); // hold it open
  t.ready.then(() => { zooming.value = true; }).catch(() => {});
  const ended = () => { // the browser ends it when the tab is hidden or resized: start again
    transition = null;
    zooming.value = false;
    clearTimeout(zoomTimer);
    zoomTimer = setTimeout(zoom, 400);
  };
  t.finished.then(ended, ended);
}
watch(fitted, (on) => { on ? nextTick(zoom) : transition?.skipTransition(); });
onMounted(() => {
  document.addEventListener('visibilitychange', zoom);
  window.addEventListener('resize', placeZoom);
});
onBeforeUnmount(() => {
  gone = true;
  document.removeEventListener('visibilitychange', zoom);
  window.removeEventListener('resize', placeZoom);
  clearTimeout(zoomTimer);
  transition?.skipTransition();
});
onBeforeUnmount(() => {
  window.removeEventListener('resize', onResize);
  clearTimeout(resizeTimer);
});

const boxStyle = computed(() => (fitted.value ? { width: `${boxWidth.value}px`, maxWidth: '100%', margin: '0 auto' } : null));
const frameStyle = computed(() => {
  if (!fitted.value) return null;
  const w = boxWidth.value * frameScale.value;
  return { width: `${w}px`, height: `${(w * 9) / 16}px` };
});

const store = useHomePageStore();
const { hero, heroDescText, heroBadges, siteData, product, discountPct, rating, canWhatsApp } = storeToRefs(store);

const isVideo = computed(() => hero.value.type === 'video' && !!hero.value.video_url);

// The product photo sells; the hero background image is the fallback
const visual = computed(() => product.value?.image || (hero.value.background_image ? store.resolveUrl(hero.value.background_image) : null));

const youtubeMatch = computed(() =>
  isVideo.value
    ? hero.value.video_url.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|live\/|(shorts)\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/)
    : null
);
const youtubeId = computed(() => youtubeMatch.value?.[2] || '');
const isShort = computed(() => !!youtubeMatch.value?.[1]);

// Tall screens get the upright version of our own sample video (hero.mp4 -> hero-phone.mp4)
const tall = ref(typeof window !== 'undefined' && window.matchMedia('(max-aspect-ratio: 3/4)').matches);
const upright = (url) => (tall.value ? url.replace(/(\/saas\/landing\/hero)\.(mp4|jpg)$/, '$1-phone.$2') : url);

const fileUrl = computed(() => {
  const url = String(hero.value.video_url || '').trim();
  return isVideo.value && !youtubeId.value && /\.(mp4|webm|mov|m4v)(\?.*)?$/i.test(url) ? upright(store.resolveUrl(url)) : '';
});
const poster = computed(() => {
  // our sample picture belongs to our sample video only, not to the owner's own link
  const ours = (v) => /^\/?saas\/landing\//.test(v || '');
  const picture = hero.value.background_image;
  if (picture && !(ours(picture) && !ours(hero.value.video_url))) return upright(store.resolveUrl(picture));
  return youtubeId.value ? `https://i.ytimg.com/vi/${youtubeId.value}/${smallPoster.value ? 'mqdefault' : 'maxresdefault'}.jpg` : '';
});
// YouTube answers with a tiny grey picture when a video has no large one
const smallPoster = ref(false);
function checkPoster(e) {
  if (youtubeId.value && e.target.naturalWidth <= 120) smallPoster.value = true;
}

// The frame takes the shape of the video, so nothing of the picture is cut off
const fileRatio = ref(0);
const ratio = computed(() => {
  if (youtubeId.value) return isShort.value ? 9 / 16 : 16 / 9;
  return fileRatio.value || (/hero-phone\.mp4$/.test(fileUrl.value) ? 9 / 16 : 16 / 9);
});

// Video buttons. It starts without sound: browsers do not autoplay a video with sound.
const videoEl = ref(null);
const frameEl = ref(null);
const muted = ref(true);
const playing = ref(false);
const calm = typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const YT = 'https://www.youtube.com';
const shown = ref(false); // the player appears once it plays and its own title bar is gone; the picture stands there until then
let heard = false;
let showTimer = null;
let listenTimer = null;

function tellPlayer(func, args = []) {
  frameEl.value?.contentWindow?.postMessage(JSON.stringify({ event: 'command', func, args }), YT);
}
function reveal(ms) {
  clearTimeout(showTimer);
  showTimer = setTimeout(() => { shown.value = true; }, ms);
}
// Ask the player to report its state (it only answers after it has started up, so ask a few times)
function listen() {
  heard = false;
  let tries = 0;
  clearInterval(listenTimer);
  listenTimer = setInterval(() => {
    if (heard || ++tries > 20) return clearInterval(listenTimer);
    frameEl.value?.contentWindow?.postMessage(JSON.stringify({ event: 'listening', id: 1 }), YT);
  }, 400);
  reveal(8000); // no report: show it anyway
}
function onPlayerMessage(e) {
  if (e.origin !== YT || !frameEl.value || e.source !== frameEl.value.contentWindow) return;
  let state;
  try { state = JSON.parse(e.data)?.info?.playerState; } catch { return; }
  heard = true;
  if (state === undefined) return;
  if (state === 1 && !playing.value) {
    playing.value = true;
    tellPlayer('unloadModule', ['captions']); // no subtitles over the picture
    if (!shown.value) reveal(5000);
  } else if (state === 2) {
    playing.value = false;
  }
}
onMounted(() => window.addEventListener('message', onPlayerMessage));
onBeforeUnmount(() => {
  window.removeEventListener('message', onPlayerMessage);
  clearTimeout(showTimer);
  clearInterval(listenTimer);
});

function togglePlay() {
  const v = videoEl.value;
  if (v) return v.paused ? v.play().catch(() => {}) : v.pause();
  tellPlayer(playing.value ? 'pauseVideo' : 'playVideo');
}
function toggleSound() {
  muted.value = !muted.value;
  if (videoEl.value) videoEl.value.muted = muted.value;
  tellPlayer(muted.value ? 'mute' : 'unMute');
}
// the player was drawn again: it starts silent
watch(frameKey, () => { muted.value = true; playing.value = false; shown.value = false; });

// A video that is set later (the shop data loads after the page appears) starts the frame check too
watch(youtubeId, (id) => { smallPoster.value = false; if (id) start(); });

</script>
