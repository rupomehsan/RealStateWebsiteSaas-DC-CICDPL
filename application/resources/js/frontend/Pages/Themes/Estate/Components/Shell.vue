<template>
  <Head :title="pageTitle">
    <meta v-if="metaDesc" head-key="description" name="description" :content="metaDesc" />
    <meta head-key="og:site_name" property="og:site_name" :content="name" />
    <meta head-key="og:title" property="og:title" :content="pageTitle" />
    <meta v-if="metaDesc" head-key="og:description" property="og:description" :content="metaDesc" />
    <meta v-if="ogImage" head-key="og:image" property="og:image" :content="ogImage" />
    <meta head-key="theme-color" name="theme-color" :content="brand" />
  </Head>

  <div class="theme-business theme-estate" :style="vars">
    <a class="bz-skip" href="#main">{{ $t("মূল অংশে যান") }}</a>

    <header class="es-header">
      <div class="bz-wrap es-bar">
        <Link href="/" class="bz-brand">
          <img v-if="logo" :src="logo" :alt="name" @error="logoFailed = true" />
          <template v-else><span class="bz-mark" aria-hidden="true">{{ initial }}</span><span class="bz-wordmark">{{ name }}</span></template>
        </Link>
        <nav class="es-nav" :aria-label="$t('মেনু')">
          <Link v-for="l in links" :key="l.href" :href="l.href" :class="{ on: active(l.href) }">{{ $t(l.text) }}</Link>
        </nav>
        <div class="es-tools">
          <LangSwitch />
          <a v-if="phone" :href="`tel:${tel(phone)}`" class="bz-btn sm es-call"><i class="fa-solid fa-phone" aria-hidden="true"></i> {{ phone }}</a>
          <button type="button" class="es-burger" :aria-label="menu ? $t('মেনু বন্ধ করুন') : $t('মেনু খুলুন')" :aria-expanded="menu" @click="menu = !menu"><i :class="menu ? 'fa-solid fa-xmark' : 'fa-solid fa-bars'" aria-hidden="true"></i></button>
        </div>
      </div>
      <nav v-if="menu" class="es-mobile" :aria-label="$t('মেনু')">
        <Link v-for="l in links" :key="l.href" :href="l.href" :class="{ on: active(l.href) }" @click="menu = false">{{ $t(l.text) }}</Link>
      </nav>
    </header>

    <main id="main" class="bz-main"><slot /></main>

    <footer class="bz-footer">
      <div class="bz-wrap es-foot">
        <div>
          <Link href="/" class="bz-brand">
            <span v-if="footLogo" class="bz-logo"><img :src="footLogo" :alt="name" @error="footLogoFailed = true" /></span>
            <template v-else><span class="bz-mark" aria-hidden="true">{{ initial }}</span><span class="bz-wordmark">{{ name }}</span></template>
          </Link>
          <p v-if="s.about" class="about">{{ s.about }}</p>
          <div v-if="socials.length" class="bz-social">
            <a v-for="x in socials" :key="x.icon" :href="x.url" target="_blank" rel="noopener" :aria-label="x.name"><i :class="x.icon" aria-hidden="true"></i></a>
          </div>
        </div>
        <div>
          <h3>{{ $t("কুইক লিংক") }}</h3>
          <ul><li v-for="l in links" :key="l.href"><Link :href="l.href">{{ $t(l.text) }}</Link></li></ul>
        </div>
        <div v-if="info.length">
          <h3>{{ $t("তথ্য") }}</h3>
          <ul><li v-for="p in info" :key="p.href"><Link :href="p.href">{{ p.title }}</Link></li></ul>
        </div>
        <div>
          <h3>{{ $t("যোগাযোগ") }}</h3>
          <ul class="bz-contact">
            <li v-if="s.address"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>{{ s.address }}</span></li>
            <li v-if="phone"><i class="fa-solid fa-phone" aria-hidden="true"></i><a :href="`tel:${tel(phone)}`">{{ phone }}</a></li>
            <li v-if="s.email"><i class="fa-regular fa-envelope" aria-hidden="true"></i><a :href="`mailto:${s.email}`">{{ s.email }}</a></li>
            <li v-if="s.hours"><i class="fa-regular fa-clock" aria-hidden="true"></i><span>{{ s.hours }}</span></li>
            <li><i class="fa-regular fa-message" aria-hidden="true"></i><Link href="/contact">{{ $t("আমাদের জানান") }}</Link></li>
          </ul>
        </div>
      </div>
      <div class="bz-footbar"><div class="bz-wrap"><span>{{ s.copyright || `© ${new Date().getFullYear()} ${name}. ${$t("সর্বস্বত্ব সংরক্ষিত।")}` }}</span></div></div>
    </footer>

    <a v-if="s.whatsapp && s.whatsapp_float !== false" class="es-wa" :href="`https://wa.me/${s.whatsapp}?text=${encodeURIComponent(waText)}`" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i></a>
  </div>
</template>

<script setup>
import "../../Business/theme.css";
import "../estate.css";
import "../lang/en.js";
import { computed, ref } from "vue";
import { usePage } from "@inertiajs/vue3";
import LangSwitch from "../../Business/Components/LangSwitch.vue";
import { url } from "../../Business/cart.js";
import { INFO, inkFor } from "../../Business/helpers.js";
import { t, useShopDefault } from "../../../../Shared/i18n.js";
import { tel } from "../estate.js";

const props = defineProps({
  title: { type: String, default: "" },
  description: { type: String, default: "" },
  image: { type: String, default: "" },
  waText: { type: String, default: "" },
});

const page = usePage();
const shop = computed(() => page.props.shop);
const s = computed(() => shop.value.settings || {});
useShopDefault(s.value.default_language);

const menu = ref(false);
const name = computed(() => s.value.site_name || "Real Estate");
const initial = computed(() => Array.from(name.value.trim())[0]?.toUpperCase() || "R");
const path = computed(() => page.url.split("?")[0]);
const active = (href) => (href === "/" ? path.value === "/" : path.value.startsWith(href));
const phone = computed(() => String(s.value.phone || "").split(/[,/;|]/)[0].trim());

/* a link is offered only when there is something behind it */
const links = computed(() =>
  [
    { href: "/", text: "হোম" },
    { href: "/properties", text: "প্রপার্টি" },
    shop.value.has_projects && { href: "/projects", text: "প্রজেক্ট" },
    shop.value.has_agents && { href: "/agents", text: "আমাদের টিম" },
    shop.value.info?.includes("about") && { href: "/page/about", text: "আমাদের সম্পর্কে" },
    shop.value.has_blog && { href: "/blog", text: "ব্লগ" },
    { href: "/contact", text: "যোগাযোগ" },
  ].filter(Boolean)
);
const info = computed(() => [
  ...(shop.value.info || []).filter((k) => k !== "about" && INFO[k]).map((k) => ({ href: `/page/${k}`, title: t(INFO[k]) })),
  ...(shop.value.pages || []).map((p) => ({ href: `/page/${p.slug}`, title: p.page_title })),
]);
const socials = computed(() =>
  [
    ["facebook", "Facebook", "fa-brands fa-facebook-f"], ["instagram", "Instagram", "fa-brands fa-instagram"], ["youtube", "YouTube", "fa-brands fa-youtube"],
    ["twitter", "X", "fa-brands fa-x-twitter"], ["tiktok", "TikTok", "fa-brands fa-tiktok"],
  ].filter(([k]) => /^https?:\/\//i.test(s.value[k] || "")).map(([k, n, icon]) => ({ name: n, icon, url: s.value[k] }))
);

const logoFailed = ref(false);
const footLogoFailed = ref(false);
const logo = computed(() => (logoFailed.value ? null : url(s.value.logo)));
const footLogo = computed(() => (footLogoFailed.value ? null : url(s.value.footer_logo)));

const pageTitle = computed(() => (props.title ? `${props.title} | ${name.value}` : s.value.meta_title || name.value));
const metaDesc = computed(() => props.description || s.value.meta_description || "");
const ogImage = computed(() => (props.image ? new URL(url(props.image), window.location.origin).href : ""));
const brand = computed(() => (/^#[0-9a-f]{6}$/i.test(shop.value.theme?.brand || "") ? shop.value.theme.brand : "#0f5c4d"));
const vars = computed(() => ({ "--brand": brand.value, "--brand-ink": inkFor(brand.value) }));
</script>
