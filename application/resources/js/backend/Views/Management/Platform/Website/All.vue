<template>
  <div class="crud-form">
    <page-header title="Website" subtitle="Everything visitors read on the main site. Prices and packages are under Plans.">
      <template #actions>
        <a class="btn btn-light btn-sm" href="/?lang=bn" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Open website</a>
      </template>
    </page-header>

    <ul class="nav nav-tabs pf-tabs mb-3" role="tablist">
      <li v-for="t in TABS" :key="t.key" class="nav-item">
        <button type="button" role="tab" class="nav-link" :class="{ active: tab === t.key }" :aria-selected="tab === t.key" @click="tab = t.key">{{ t.label }}</button>
      </li>
    </ul>

    <div v-if="!site" class="card"><div class="card-body"><span class="skeleton"></span></div></div>

    <!-- Name and contact -->
    <form v-else-if="tab === 'brand'" class="card" @submit.prevent="save('site/brand', brand)">
      <div class="card-body">
        <p class="text-muted">Shown in the menu, the footer and on the policy pages. Empty details are not shown.</p>
        <div class="row g-3">
          <div v-for="f in BRAND" :key="f.key" class="col-md-6">
            <label class="form-label" :for="`b-${f.key}`">{{ f.label }}</label>
            <input :id="`b-${f.key}`" v-model.trim="brand[f.key]" :type="f.type || 'text'" class="form-control" :placeholder="site.brand_default[f.key] || f.example" />
            <field-error :errors="errors[f.key]" />
          </div>
        </div>
      </div>
      <div class="card-footer form-actions"><button class="btn btn-primary" :disabled="saving"><i class="fa-solid fa-check" aria-hidden="true"></i> Save changes</button></div>
    </form>

    <!-- Texts -->
    <form v-else-if="tab === 'texts'" @submit.prevent="saveTexts">
      <div class="card mb-3"><div class="card-body">
        <input v-model.trim="search" type="search" class="form-control" placeholder="Search a text…" aria-label="Search a text" />
        <small class="text-muted d-block mt-2">Words that start with a colon or stand in braces, such as <code>:days</code> or <code>{n}</code>, are filled in by the site: keep them. Empty a text to get the original back.</small>
      </div></div>
      <details v-for="(group, i) in shownGroups" :key="group.title" class="card mb-2" :open="Boolean(search) || i === 0">
        <summary class="card-header"><b>{{ group.title }}</b> <small class="text-muted">({{ group.items.length }})</small></summary>
        <div class="card-body">
          <div v-for="item in group.items" :key="item.key" class="pf-text">
            <both-languages :id="`t-${item.n}`" :model-value="item" :rows="item.key.length > 55 ? Math.min(6, Math.ceil(item.key.length / 55)) : 0" @update:model-value="Object.assign(item, $event)" />
            <button v-if="item.bn !== item.key || item.en !== item.default_en" type="button" class="btn btn-link btn-sm px-0" @click="item.bn = item.key; item.en = item.default_en">Use the original</button>
          </div>
        </div>
      </details>
      <p v-if="!shownGroups.length" class="text-muted text-center py-4">No matching results</p>
      <div class="card pf-save"><div class="card-body d-flex align-items-center justify-content-between gap-2">
        <span class="text-muted">Changed texts: {{ changedTexts.length }}</span>
        <button class="btn btn-primary" :disabled="saving || !changedTexts.length"><i class="fa-solid fa-check" aria-hidden="true"></i> Save changes</button>
      </div></div>
    </form>

    <!-- Questions -->
    <form v-else-if="tab === 'faq'" @submit.prevent="save('site/faq', { items: faq })">
      <p class="text-muted"><code>:days</code> becomes the trial days and <code>:plans</code> the plans with an own domain.</p>
      <div v-for="(item, i) in faq" :key="item.n" class="card mb-2">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <b>{{ i + 1 }}</b>
            <div class="d-flex gap-1">
              <button type="button" class="btn btn-light btn-sm" :disabled="i === 0" title="Move up" aria-label="Move up" @click="move(i, -1)"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button>
              <button type="button" class="btn btn-light btn-sm" :disabled="i === faq.length - 1" title="Move down" aria-label="Move down" @click="move(i, 1)"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></button>
              <button type="button" class="btn btn-outline-danger btn-sm" title="Remove" aria-label="Remove" @click="faq.splice(i, 1)"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
            </div>
          </div>
          <both-languages :id="`q-${item.n}`" v-model="item.q" label="Question" :maxlength="300" />
          <both-languages :id="`a-${item.n}`" v-model="item.a" class="mt-1" label="Answer" :rows="3" :maxlength="3000" />
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2 justify-content-between mt-3">
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-light" @click="faq.push({ n: ++counter, q: { bn: '', en: '' }, a: { bn: '', en: '' } })"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add a question</button>
          <button v-if="site.faq_changed" type="button" class="btn btn-light" @click="reset('site/faq', { items: [] })">Bring the original back</button>
        </div>
        <button class="btn btn-primary" :disabled="saving || !faq.length"><i class="fa-solid fa-check" aria-hidden="true"></i> Save changes</button>
      </div>
    </form>

    <!-- Policy and help pages -->
    <form v-else @submit.prevent="savePage">
      <div class="d-flex flex-wrap gap-2 mb-3">
        <button v-for="p in site.pages" :key="p.page" type="button" class="btn btn-sm" :class="page === p.page ? 'btn-primary' : 'btn-light'" @click="page = p.page">{{ PAGES[p.page] }}</button>
      </div>
      <div class="card">
        <div class="card-body">
          <p v-if="!current.changed" class="text-muted">This is the original draft. The page tells visitors so until you save your own version.</p>
          <p class="text-muted small">You can use: <code v-for="v in VALUES" :key="v" class="me-2">{{ v }}</code></p>
          <div v-for="lang in LANGS" :key="page + lang.code" class="mb-3">
            <label class="form-label" :for="`page_${page}_${lang.code}`" translate="no">{{ lang.name }}</label>
            <text-editor :name="`page_${page}_${lang.code}`" :value="current[lang.code]" :rows="12" />
          </div>
        </div>
        <div class="card-footer form-actions">
          <button v-if="current.changed" type="button" class="btn btn-light" @click="reset(`site/pages/${page}`, { bn: '', en: '' })">Bring the original back</button>
          <button class="btn btn-primary" :disabled="saving"><i class="fa-solid fa-check" aria-hidden="true"></i> Save changes</button>
        </div>
      </div>
    </form>
  </div>
</template>

<script>
import TextEditor from "../../../../GlobalComponents/FormComponents/TextEditor.vue";
import api, { errorMessage } from "../api.js";
import BothLanguages from "../components/BothLanguages.vue";
import FieldError from "../components/FieldError.vue";

export default {
  components: { BothLanguages, FieldError, TextEditor },
  data: () => ({
    site: null, brand: {}, groups: [], faq: [], page: "terms", tab: "brand", search: "", saving: false, errors: {}, counter: 0, saved: {},
    TABS: [
      { key: "brand", label: "Name and contact" },
      { key: "texts", label: "Texts" },
      { key: "faq", label: "Questions" },
      { key: "pages", label: "Policy pages" },
    ],
    BRAND: [
      { key: "name", label: "Site name" },
      { key: "full_name", label: "Full name" },
      { key: "email", label: "E-mail", type: "email" },
      { key: "phone", label: "Phone" },
      { key: "whatsapp", label: "WhatsApp number", example: "8801XXXXXXXXX" },
      { key: "facebook", label: "Facebook page", type: "url", example: "https://facebook.com/…" },
      { key: "address_bn", label: "Address (Bangla)" },
      { key: "address_en", label: "Address (English)" },
      { key: "hours_bn", label: "Support hours (Bangla)" },
      { key: "hours_en", label: "Support hours (English)" },
    ],
    PAGES: { terms: "Terms of use", privacy: "Privacy policy", refund: "Refund policy", help: "Help" },
    LANGS: [{ code: "bn", name: "বাংলা" }, { code: "en", name: "English" }],
    VALUES: [":app", ":email", ":phone", ":whatsapp", ":address", ":hours", ":grace_days", ":purge_days", ":domain_plans"],
  }),
  computed: {
    current() {
      return this.site.pages.find((p) => p.page === this.page);
    },
    changedTexts() {
      return this.groups.flatMap((g) => g.items).filter((i) => i.bn !== this.saved[i.key].bn || i.en !== this.saved[i.key].en);
    },
    shownGroups() {
      const q = this.search.toLowerCase();
      if (!q) return this.groups;
      return this.groups
        .map((g) => ({ ...g, items: g.items.filter((i) => `${i.bn} ${i.en} ${i.key}`.toLowerCase().includes(q)) }))
        .filter((g) => g.items.length);
    },
  },
  created() {
    this.load();
  },
  methods: {
    async load() {
      try {
        const site = (await api.get("site")).data.data;
        this.brand = { ...site.brand };
        this.groups = site.groups.map((g) => ({ title: g.title, items: g.items.map((i) => ({ ...i, n: ++this.counter })) }));
        this.saved = Object.fromEntries(site.groups.flatMap((g) => g.items).map((i) => [i.key, { bn: i.bn, en: i.en }]));
        this.faq = site.faq.map((i) => ({ ...i, n: ++this.counter }));
        this.site = site;
      } catch (e) {
        window.s_alert(errorMessage(e), "error");
      }
    },
    async save(url, data) {
      this.saving = true;
      this.errors = {};
      try {
        await api.put(url, data);
        window.s_alert("Saved");
        await this.load();
      } catch (e) {
        this.errors = e.response?.data?.errors || {};
        window.s_alert(errorMessage(e), "error");
      } finally {
        this.saving = false;
      }
    },
    saveTexts() {
      return this.save("site/texts", { items: this.changedTexts.map(({ key, bn, en }) => ({ key, bn, en })) });
    },
    savePage() {
      const html = (code) => document.getElementById(`page_${this.page}_${code}`).value || this.current[code];
      return this.save(`site/pages/${this.page}`, { bn: html("bn"), en: html("en") });
    },
    async reset(url, data) {
      if (await window.s_confirm("Your changes here will be removed. Continue?")) this.save(url, data);
    },
    move(i, by) {
      this.faq.splice(i + by, 0, this.faq.splice(i, 1)[0]);
    },
  },
};
</script>
