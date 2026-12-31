<template>
  <Head :title="`${title} | ${shop.name}`" />
  <div class="sl" :style="{ '--c': shop.color, '--on': onColor }">
    <!-- Photo: Unsplash (free licence), photo-1553413077-190dd305871c -->
    <aside class="sl-side" :style="{ backgroundImage: `linear-gradient(180deg, rgba(9, 14, 24, .72) 0%, rgba(9, 14, 24, .25) 38%, rgba(9, 14, 24, .88) 100%), url(${asset('saas/estate/2.svg')})` }">
      <div class="sl-brand"><img v-if="shop.logo" :src="asset(shop.logo)" :alt="shop.name" /><template v-else><span class="sl-mark" aria-hidden="true">{{ initial }}</span>{{ shop.name }}</template></div>
      <div class="sl-pitch">
        <h2>{{ t("আপনার প্রপার্টি, এক জায়গায়") }}</h2>
        <p>{{ t("প্রপার্টি, প্রজেক্ট আর ইনকোয়ারি এখান থেকেই চালান।") }}</p>
      </div>
    </aside>

    <main class="sl-main">
      <div class="sl-top">
        <a href="/"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ t("ওয়েবসাইট দেখুন") }}</a>
        <div class="sl-lang" role="group" :aria-label="t('ভাষা')"><button v-for="l in LOCALES" :key="l.code" type="button" :aria-pressed="locale === l.code" @click="setLocale(l.code)">{{ l.label }}</button></div>
      </div>

      <slot />
    </main>
  </div>
</template>

<script>
// The frame of a shop's admin login pages: the shop's own name and colour beside a form.
import { t, locale, setLocale, useShopDefault, addMessages, LOCALES } from "../../../Shared/i18n.js";

addMessages("en", {
  "আপনার প্রপার্টি, এক জায়গায়": "All your properties in one place",
  "প্রপার্টি, প্রজেক্ট আর ইনকোয়ারি এখান থেকেই চালান।": "Run your properties, projects and inquiries from here.",
  "ওয়েবসাইট দেখুন": "View website",
  "ভাষা": "Language",
  "ইমেইল": "E-mail",
  "সংযোগ করা যায়নি। ইন্টারনেট দেখে আবার চেষ্টা করুন।": "Could not connect. Check your internet and try again.",
  "অনেকবার চেষ্টা হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।": "Too many tries. Wait a little and try again.",
});

/** POST to the shop's API; the page itself shows what went wrong. */
export async function post(path, body) {
  const res = await fetch(`/api/v1/${path}`, { method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json" }, body: JSON.stringify(body) }).catch(() => null);
  if (!res || res.status >= 500) throw new Error(t("সংযোগ করা যায়নি। ইন্টারনেট দেখে আবার চেষ্টা করুন।"));
  if (res.status === 429) throw new Error(t("অনেকবার চেষ্টা হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।"));
  return res.ok ? (await res.json()).data ?? {} : null;
}

export default {
  props: { shop: { type: Object, required: true }, title: { type: String, required: true } },
  setup: () => ({ t, locale, setLocale, LOCALES }),
  computed: {
    initial() {
      return Array.from(this.shop.name.trim())[0]?.toUpperCase();
    },
    onColor() {
      const [r, g, b] = [1, 3, 5].map((i) => parseInt(this.shop.color.slice(i, i + 2), 16));
      return (r * 299 + g * 587 + b * 114) / 1000 > 150 ? "#111827" : "#ffffff";
    },
  },
  created() {
    useShopDefault(this.shop.language);
  },
  methods: { asset: (path) => "/" + path },
};
</script>

<style>
@import url("https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap");
.sl, .sl * { box-sizing: border-box; }
.sl { min-height: 100vh; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); background: #fff; color: #1f2430; font-family: "Hind Siliguri", "Noto Sans Bengali", "Poppins", sans-serif; font-size: 16px; line-height: 1.6; }
.sl-side { background: #0f1625 center / cover no-repeat; color: #fff; padding: 40px 48px 48px; display: flex; flex-direction: column; justify-content: space-between; gap: 40px; }
.sl-brand { display: flex; align-items: center; gap: 12px; font-size: 22px; font-weight: 700; }
.sl-brand img { max-height: 52px; max-width: 220px; background: #fff; border-radius: 8px; padding: 6px; }
.sl-mark { width: 42px; height: 42px; border-radius: 10px; display: grid; place-items: center; background: var(--c); color: var(--on); }
.sl-pitch h2 { font-size: clamp(28px, 3vw, 40px); line-height: 1.3; font-weight: 700; margin: 0 0 10px; color: inherit; text-wrap: balance; }
.sl-pitch p { font-size: 18px; margin: 0; max-width: 32em; }
.sl-main { display: flex; flex-direction: column; padding: 28px 40px 40px; }
.sl-main a { color: var(--c); font-weight: 600; text-decoration: none; }
.sl-main a:hover { text-decoration: underline; }
.sl-top { display: flex; justify-content: space-between; align-items: center; }
.sl-lang { display: flex; border: 1px solid #d9dce3; border-radius: 999px; padding: 3px; }
.sl-lang button { border: 0; background: none; border-radius: 999px; padding: 4px 13px; font: inherit; font-size: 14px; color: #565d6d; }
.sl-lang button[aria-pressed="true"] { background: var(--c); color: var(--on); }
.sl-form { width: 100%; max-width: 400px; margin: auto; padding: 32px 0; }
.sl-form h1 { font-size: 30px; font-weight: 700; margin: 0 0 4px; }
.sl-sub { color: #565d6d; margin: 0 0 26px; }
.sl-form label { display: block; font-weight: 600; margin: 0 0 6px; }
.sl-form input:not([type="checkbox"]) { width: 100%; height: 50px; border: 1px solid #c6cad3; border-radius: 10px; padding: 0 14px; font: inherit; background: #fff; color: inherit; }
.sl-form input:focus-visible, .sl button:focus-visible, .sl a:focus-visible { outline: 2px solid var(--c); outline-offset: 2px; }
.sl-row { display: flex; flex-wrap: wrap; justify-content: space-between; margin-top: 20px; }
.sl-row a { font-size: 15px; }
.sl-pass { position: relative; }
.sl-form .sl-pass input { padding-right: 52px; }
.sl-form .sl-code { font-size: 26px; letter-spacing: 10px; text-align: center; }
.sl-form .sl-code + .sl-go, .sl-form input + .sl-go { margin-top: 22px; }
.sl-main a.sl-go { display: grid; place-items: center; color: var(--on); }
.sl-pass button { position: absolute; right: 3px; top: 3px; width: 44px; height: 44px; border: 0; background: none; color: #565d6d; }
.sl-form .sl-check { display: flex; align-items: center; gap: 10px; font-weight: 400; margin: 18px 0 22px; cursor: pointer; }
.sl-check input { width: 18px; height: 18px; accent-color: var(--c); }
.sl-go { width: 100%; min-height: 52px; border: 0; border-radius: 10px; background: var(--c); color: var(--on); font: inherit; font-size: 17px; font-weight: 700; }
.sl-go:hover { filter: brightness(0.92); }
.sl-go:disabled { opacity: 0.65; }
.sl-note { text-align: center; color: #565d6d; margin: 20px 0 0; }
.sl-error { background: #fdecec; color: #a01717; border-radius: 10px; padding: 11px 14px; margin-bottom: 18px; }
@media (max-width: 860px) {
  .sl { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto 1fr; }
  .sl-side { padding: 18px 20px; min-height: 150px; }
  .sl-pitch { display: none; }
  .sl-main { padding: 18px 20px 28px; }
  .sl-form { margin: 0 auto; }
}
</style>
