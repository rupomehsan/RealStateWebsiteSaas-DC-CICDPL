<template>
  <Shell :description="shop.settings.about || ''">
    <section class="es-hero" :class="{ plain: !slide?.background_image }">
      <img v-if="slide?.background_image" :key="slide.id" :src="url(slide.background_image)" :alt="slide.image_alt_text || ''" />
      <div class="bz-wrap es-hero-in">
        <p v-if="slide?.subheading" class="es-eyebrow">{{ slide.subheading }}</p>
        <h1>{{ slide?.heading || $t("আপনার ঠিকানা খুঁজে নিন") }}</h1>
        <p class="lead">{{ $plain(slide?.description) || $t("ফ্ল্যাট, বাড়ি আর জমি, এক জায়গায়।") }}</p>
        <SmartLink v-if="slide?.button_text" :href="slide.button_link || '/properties'" class="bz-btn lg">{{ slide.button_text }}</SmartLink>
        <div v-if="slides.length > 1" class="es-dots"><button v-for="(x, i) in slides" :key="x.id" type="button" :class="{ on: i === at }" :aria-label="$t('ছবি {n}', { n: i + 1 })" @click="at = i"></button></div>
      </div>
    </section>
    <div class="bz-wrap es-lift"><Search :types="types" :areas="areas" /></div>

    <section class="bz-wrap bz-section">
      <div class="bz-st-row"><SectionTitle :title="$t('বাছাই করা প্রপার্টি')" :sub="$t('এখন যা পাওয়া যাচ্ছে')" left /><Link v-if="featured.length" href="/properties" class="bz-link">{{ $t("সব প্রপার্টি দেখুন") }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></Link></div>
      <div v-if="featured.length" class="es-grid"><PropertyCard v-for="p in featured" :key="p.slug" :p="p" /></div>
      <div v-else class="bz-empty"><span class="bz-empty-ico"><i class="fa-solid fa-building" aria-hidden="true"></i></span><h2>{{ $t("শীঘ্রই নতুন প্রপার্টি আসছে") }}</h2><p>{{ $t("কিছুদিন পর আবার দেখুন।") }}</p></div>
    </section>

    <section v-if="types.length > 1" class="es-band"><div class="bz-wrap bz-section">
      <SectionTitle :title="$t('ধরন অনুযায়ী দেখুন')" />
      <div class="es-types">
        <Link v-for="x in types" :key="x.slug" :href="`/properties?type=${x.slug}`"><img v-if="x.image" :src="url(x.image)" alt="" loading="lazy" /><i v-else :class="/^fa/.test(x.icon || '') ? x.icon : 'fa-solid fa-building'" aria-hidden="true"></i><b>{{ x.name }}</b><small>{{ $t("{n}টি প্রপার্টি", { n: x.count }) }}</small></Link>
      </div>
    </div></section>

    <section v-if="projects.length" class="bz-wrap bz-section">
      <div class="bz-st-row"><SectionTitle :title="$t('আমাদের প্রজেক্ট')" :sub="$t('চলমান, আসছে আর শেষ হওয়া কাজ')" left /><Link href="/projects" class="bz-link">{{ $t("সব দেখুন") }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></Link></div>
      <div class="es-grid"><ProjectCard v-for="p in projects" :key="p.slug" :p="p" /></div>
    </section>

    <section v-if="stats.length > 1" class="es-stats"><div class="bz-wrap"><div v-for="x in stats" :key="x[0]"><b>{{ number(x[1]) }}</b><span>{{ $t(x[0]) }}</span></div></div></section>

    <section v-if="benefits.length" class="bz-wrap bz-section"><div class="es-why">
      <div v-for="b in benefits" :key="b.id"><img v-if="b.icon_image" :src="url(b.icon_image)" alt="" loading="lazy" /><i v-else :class="/^fa/.test(b.icon || '') ? b.icon : 'fa-solid fa-check'" aria-hidden="true"></i><h3>{{ b.title }}</h3><p>{{ $plain(b.description) }}</p></div>
    </div></section>

    <section v-if="agents.length" class="es-band"><div class="bz-wrap bz-section">
      <SectionTitle :title="$t('আমাদের টিম')" :sub="$t('যাঁরা আপনাকে সাহায্য করবেন')" />
      <div class="es-grid"><AgentCard v-for="a in agents" :key="a.name" :a="a" /></div>
    </div></section>

    <section v-if="testimonials.length" class="bz-wrap bz-section">
      <SectionTitle :title="$t('ক্লায়েন্টরা যা বলছেন')" />
      <div class="es-grid"><figure v-for="x in testimonials" :key="x.id" class="es-quote"><Stars :value="Number(x.rating) || 5" /><blockquote>{{ $plain(x.testimonial_text) }}</blockquote><figcaption><b>{{ x.customer_name }}</b><small v-if="x.customer_location">{{ x.customer_location }}</small></figcaption></figure></div>
    </section>

    <section v-if="posts.length" class="bz-wrap bz-section tight">
      <div class="bz-st-row"><SectionTitle :title="$t('ব্লগ')" left /><Link href="/blog" class="bz-link">{{ $t("সব দেখুন") }}</Link></div>
      <div class="bz-posts" :class="`n${Math.min(posts.length, 3)}`"><PostCard v-for="p in posts" :key="p.slug" :post="p" /></div>
    </section>

    <section class="bz-wrap bz-section"><div class="es-cta"><div><h2>{{ $t("পছন্দের প্রপার্টি পাচ্ছেন না?") }}</h2><p>{{ $t("কী খুঁজছেন জানান, আমরা খুঁজে দেব।") }}</p></div><Link href="/contact" class="bz-btn lg">{{ $t("আমাদের জানান") }}</Link></div></section>
  </Shell>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import Shell from "./Components/Shell.vue";
import Search from "./Components/Search.vue";
import PropertyCard from "./Components/PropertyCard.vue";
import ProjectCard from "./Components/ProjectCard.vue";
import AgentCard from "./Components/AgentCard.vue";
import SectionTitle from "../Business/Components/SectionTitle.vue";
import PostCard from "../Business/Components/PostCard.vue";
import SmartLink from "../Business/Components/SmartLink.vue";
import Stars from "../Business/Components/Stars.vue";
import { url } from "../Business/cart.js";
import { number } from "./estate.js";

const props = defineProps({ shop: Object, slides: { type: Array, default: () => [] }, featured: { type: Array, default: () => [] }, types: { type: Array, default: () => [] }, projects: { type: Array, default: () => [] }, agents: { type: Array, default: () => [] }, benefits: { type: Array, default: () => [] }, testimonials: { type: Array, default: () => [] }, posts: { type: Array, default: () => [] }, areas: { type: Array, default: () => [] }, numbers: { type: Object, default: () => ({}) } });

const at = ref(0);
const slide = computed(() => props.slides[at.value]);
let timer = null;
onMounted(() => {
  if (props.slides.length < 2 || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  timer = setInterval(() => !document.hidden && (at.value = (at.value + 1) % props.slides.length), 7000);
});
onBeforeUnmount(() => clearInterval(timer));

/* counted from the company's own rows, never invented */
const stats = computed(() => [["এখন অফারে", props.numbers.offered], ["বিক্রি ও ভাড়া সম্পন্ন", props.numbers.done], ["প্রজেক্ট", props.numbers.projects], ["কনসালট্যান্ট", props.numbers.agents]].filter(([, n]) => n > 0));
</script>
