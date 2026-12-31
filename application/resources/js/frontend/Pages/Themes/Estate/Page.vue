<template>
  <Shell :title="page.meta_title || title" :description="page.meta_description || ''" :image="page.image || ''">
    <PageBar :trail="[{ label: $t('হোম'), href: '/' }, { label: title }]" />

    <section class="bz-wrap bz-section">
      <!-- showrooms -->
      <template v-if="page.kind === 'outlets'">
        <h1 class="bz-pagehead">{{ title }}</h1>
        <div class="bz-outlets">
          <article v-for="o in page.outlets" :key="o.id" class="bz-outlet">
            <img v-if="!isPlaceholder(o.image)" :src="url(o.image)" :alt="o.title" loading="lazy" />
            <div>
              <h2>{{ o.title }}</h2>
              <p v-if="o.address"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>{{ o.address }}</span></p>
              <p v-if="o.opening"><i class="fa-regular fa-clock" aria-hidden="true"></i><span>{{ o.opening }}</span></p>
              <p v-for="phone in o.phones" :key="phone"><i class="fa-solid fa-phone" aria-hidden="true"></i><a :href="`tel:${phone.replace(/[^\d+]/g, '')}`">{{ phone }}</a></p>
              <p v-if="o.about" class="about">{{ o.about }}</p>
              <div class="acts">
                <a v-if="!isEmbed(o.map) && (o.map || o.address)" class="bz-btn sm outline" :href="o.map || `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(o.address)}`" target="_blank" rel="noopener"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> {{ $t("ম্যাপে দেখুন") }}</a>
                <a v-if="/^https?:/.test(o.video || '')" class="bz-btn sm outline" :href="o.video" target="_blank" rel="noopener"><i class="fa-solid fa-play" aria-hidden="true"></i> {{ $t("ভিডিও দেখুন") }}</a>
              </div>
            </div>
            <iframe v-if="isEmbed(o.map)" :src="o.map" :title="o.title" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
          </article>
        </div>
      </template>

      <!-- videos -->
      <template v-else-if="page.kind === 'videos'">
        <h1 class="bz-pagehead">{{ title }}</h1>
        <div class="bz-videos">
          <figure v-for="v in page.videos" :key="v.id">
            <div class="bz-video">
              <iframe v-if="youtubeId(v.url)" :src="`https://www.youtube-nocookie.com/embed/${youtubeId(v.url)}`" :title="v.title" loading="lazy" allowfullscreen></iframe>
              <video v-else-if="/\.(mp4|webm)(\?|$)/i.test(v.url)" :src="v.url" controls preload="metadata" playsinline></video>
              <a v-else class="ext" :href="v.url" target="_blank" rel="noopener"><i class="fa-solid fa-circle-play" aria-hidden="true"></i> {{ $t("ভিডিও দেখুন") }}</a>
            </div>
            <figcaption v-if="v.title">{{ v.title }}</figcaption>
          </figure>
        </div>
      </template>

      <!-- about us -->
      <template v-else-if="page.kind === 'about'">
        <h1 class="bz-pagehead">{{ title }}</h1>
        <article v-for="part in page.parts" :key="part.id" class="bz-about" :class="{ pic: picture(part) }">
          <img v-if="picture(part)" :src="url(picture(part))" :alt="part.section_title || title" loading="lazy" />
          <div>
            <small v-if="part.section_sub_title">{{ part.section_sub_title }}</small>
            <h2 v-if="part.section_title">{{ part.section_title }}</h2>
            <div class="bz-text" v-html="part.section_description"></div>
            <SmartLink v-if="part.btn_text" :href="part.btn_link" class="bz-btn">{{ part.btn_text }}</SmartLink>
          </div>
        </article>
      </template>

      <div v-else class="bz-article">
        <h1>{{ title }}</h1>

        <template v-if="page.kind === 'faq'">
          <div v-if="faqs.length" class="bz-faq">
            <details v-for="(f, i) in faqs" :key="f.id" :open="i === 0">
              <summary>{{ f.question }}<i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
              <p>{{ $plain(f.answer) }}</p>
            </details>
          </div>
          <p v-else class="meta">{{ $t("এখনো কোনো প্রশ্ন যোগ করা হয়নি।") }}</p>
        </template>

        <template v-else>
          <img v-if="page.image && !isPlaceholder(page.image)" :src="url(page.image)" :alt="title" />
          <div class="bz-text" v-html="page.content"></div>
        </template>
      </div>
    </section>
  </Shell>
</template>

<script setup>
import { computed } from "vue";
import { t } from "../../../Shared/i18n.js";
import Shell from "./Components/Shell.vue";
import PageBar from "../Business/Components/PageBar.vue";
import SmartLink from "../Business/Components/SmartLink.vue";
import { url } from "../Business/cart.js";
import { INFO, isPlaceholder, realImage, youtubeId } from "../Business/helpers.js";

/** /page/…: FAQ, about, outlets, videos, the policies (each from its own menu of the panel) and the owner's Custom Pages */
const props = defineProps({ shop: Object, page: Object, faqs: { type: Array, default: () => [] } });
const title = computed(() => props.page.title || t(INFO[props.page.name || props.page.kind]));
const picture = (part) => realImage([part.image, part.banner_bg]);
const isEmbed = (link) => /^https:\/\/(www|maps)\.google\.[a-z.]+\/maps\/embed/.test(link || "");
</script>
