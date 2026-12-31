<template>
  <div class="dashboard" translate="no">
    <page-header :title="greeting" :subtitle="today">
      <template #actions>
        <router-link v-if="can('property-create')" class="btn btn-primary btn-sm" :to="{ name: 'CreateProperty' }"><i class="fa-solid fa-plus" aria-hidden="true"></i> {{ say("Add property", "প্রপার্টি যোগ করুন") }}</router-link>
        <button type="button" class="btn btn-light btn-sm" :disabled="loading" @click="load"><i class="fa-solid fa-rotate-right" :class="{ 'fa-spin': loading }" aria-hidden="true"></i> {{ say("Refresh", "রিফ্রেশ") }}</button>
      </template>
    </page-header>

    <div v-if="error" class="alert alert-danger">
      <span>{{ say("Dashboard data couldn't be loaded.", "ড্যাশবোর্ডের ডেটা আনা যায়নি।") }}</span>
      <button type="button" class="btn btn-link btn-xs ms-auto" @click="load">{{ say("Try again", "আবার চেষ্টা করুন") }}</button>
    </div>

    <template v-if="d">
      <section v-if="cards.length" class="ed-cards"><stat-card v-for="c in cards" :key="c.label" v-bind="c" /></section>
      <empty-state v-else icon="fa-solid fa-building" :title="say('Welcome', 'স্বাগতম')" :text="say('Choose a page from the menu to start.', 'শুরু করতে মেনু থেকে একটা পেজ বেছে নিন।')" />

      <div v-if="d.inquiries" class="ed-row">
        <div class="card">
          <div class="card-header"><h5 class="card-title">{{ say("Latest inquiries", "সর্বশেষ ইনকোয়ারি") }}</h5><router-link :to="{ name: 'AllInquiry' }">{{ say("See all", "সব দেখুন") }}</router-link></div>
          <div v-if="d.inquiries.latest.length" class="table-responsive">
            <table class="table table-hover mb-0">
              <thead><tr><th>{{ say("Name", "নাম") }}</th><th>{{ say("Phone", "ফোন") }}</th><th>{{ say("About", "বিষয়") }}</th><th>{{ say("Stage", "ধাপ") }}</th></tr></thead>
              <tbody><tr v-for="i in d.inquiries.latest" :key="i.slug">
                <td><router-link v-if="can('inquiry-details')" :to="{ name: 'DetailsInquiry', params: { id: i.slug } }">{{ i.name }}</router-link><template v-else>{{ i.name }}</template></td>
                <td><a :href="`tel:${i.phone}`">{{ i.phone }}</a></td><td>{{ i.about || "—" }}</td><td>{{ stage(i.stage) }}</td>
              </tr></tbody>
            </table>
          </div>
          <div v-else class="card-body">{{ say("Nobody has written yet. Messages from your website show up here.", "এখনো কেউ লেখেননি। ওয়েবসাইট থেকে আসা মেসেজ এখানে দেখা যাবে।") }}</div>
        </div>
        <div class="ed-stack">
          <div class="card">
            <div class="card-header"><h5 class="card-title">{{ say("Lead stages", "লিডের ধাপ") }}</h5></div>
            <ul class="card-body ed-stages"><li v-for="s in stages" :key="s.key"><span>{{ s.label }}</span><i :style="{ width: s.width }"></i><b>{{ s.n }}</b></li></ul>
          </div>
          <div v-if="d.inquiries.visits.length" class="card">
            <div class="card-header"><h5 class="card-title">{{ say("Coming visits", "সামনের ভিজিট") }}</h5></div>
            <ul class="card-body ed-visits"><li v-for="v in d.inquiries.visits" :key="v.slug"><b>{{ day(v.visit) }}</b> {{ v.name }} · {{ v.phone }}<small v-if="v.about">{{ v.about }}</small></li></ul>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import axios from "axios";
import { auth_store } from "../../../GlobalStore/auth_store";
import { locale } from "../../../plugins/i18n";

const STAGES = { new: ["New", "নতুন"], contacted: ["Contacted", "কথা হয়েছে"], visited: ["Visited", "ভিজিট হয়েছে"], negotiating: ["Negotiating", "দরদাম চলছে"], won: ["Won", "সফল"], lost: ["Lost", "হয়নি"] };

const auth = auth_store();
const can = (slug) => auth.has_permission(slug);
const say = (en, bn) => (locale.value === "bn" ? bn : en);
const lang = () => (locale.value === "bn" ? "bn-BD" : "en-GB");
const day = (v) => new Date(v).toLocaleDateString(lang(), { day: "numeric", month: "short" });
const stage = (key) => say(...(STAGES[key] || [key, key]));

const d = ref(null);
const loading = ref(false);
const error = ref(false);
async function load() {
  loading.value = true;
  error.value = false;
  try {
    d.value = (await axios.get("get-all-dashboard-data", { noCache: true })).data.data;
  } catch (e) {
    error.value = true;
    console.error("Dashboard data failed to load", e);
  } finally {
    loading.value = false;
  }
}
load();

const greeting = computed(() => `${say("Hello", "স্বাগতম")}${auth.auth_info?.name ? ", " + auth.auth_info.name : ""}`);
const today = computed(() => new Date().toLocaleDateString(lang(), { weekday: "long", day: "numeric", month: "long", year: "numeric" }));
const cards = computed(() => {
  const p = d.value?.properties;
  const i = d.value?.inquiries;
  const closed = p ? (p.states.sold || 0) + (p.states.rented || 0) : 0;
  return [
    i && { label: say("New inquiries", "নতুন ইনকোয়ারি"), value: i.stages.new || 0, icon: "fa-solid fa-envelope-open-text", tone: "danger", hint: say(`${i.month} in the last 30 days`, `গত ৩০ দিনে ${i.month}টি`), to: { name: "AllInquiry" } },
    p && { label: say("For sale", "বিক্রয়ের জন্য"), value: p.sale, icon: "fa-solid fa-building", tone: "primary", hint: say("On your website now", "এখন ওয়েবসাইটে আছে"), to: { name: "AllProperty" } },
    p && { label: say("For rent", "ভাড়ার জন্য"), value: p.rent, icon: "fa-solid fa-key", tone: "info", hint: say("On your website now", "এখন ওয়েবসাইটে আছে"), to: { name: "AllProperty" } },
    p && { label: say("Sold and rented", "বিক্রি ও ভাড়া হয়েছে"), value: closed, icon: "fa-solid fa-handshake", tone: "success", hint: say(`${p.states.booked || 0} booked`, `${p.states.booked || 0}টি বুকড`), to: { name: "AllProperty" } },
    d.value?.projects !== undefined && { label: say("Projects", "প্রজেক্ট"), value: d.value.projects, icon: "fa-solid fa-city", tone: "warning", to: { name: "AllProject" } },
    d.value?.agents !== undefined && { label: say("Agents", "এজেন্ট"), value: d.value.agents, icon: "fa-solid fa-user-tie", tone: "primary", to: { name: "AllAgent" } },
  ].filter(Boolean);
});
const stages = computed(() => {
  const n = d.value?.inquiries?.stages || {};
  const most = Math.max(1, ...Object.values(n));
  return Object.keys(STAGES).map((key) => ({ key, label: stage(key), n: n[key] || 0, width: `${((n[key] || 0) / most) * 100}%` }));
});
</script>

<style scoped>
.ed-cards { display: grid; gap: 16px; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); margin-bottom: 20px; }
.ed-row { display: grid; gap: 20px; align-items: start; }
@media (min-width: 1100px) { .ed-row { grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr); } }
.ed-stack { display: grid; gap: 20px; }
.ed-stages, .ed-visits { list-style: none; margin: 0; display: grid; gap: 10px; }
.ed-stages li { display: grid; grid-template-columns: 110px 1fr 28px; align-items: center; gap: 10px; }
.ed-stages i { height: 8px; border-radius: 4px; background: var(--primary-color, #2563eb); }
.ed-stages b { text-align: right; }
.ed-visits small { display: block; opacity: 0.7; }
</style>
