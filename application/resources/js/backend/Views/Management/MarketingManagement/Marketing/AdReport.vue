<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Ad report', 'বিজ্ঞাপনের রিপোর্ট')" :subtitle="say('Which place or ad brought the website orders, and what became of them.', 'ওয়েবসাইটের অর্ডার কোথা থেকে বা কোন বিজ্ঞাপন থেকে এলো, আর শেষে কী হলো।')" />
    <list-card :loading="!ready" :empty="rows.length ? '' : say('No website order in these days', 'এই সময়ে ওয়েবসাইটে কোনো অর্ডার নেই')" icon="fa-solid fa-chart-column">
      <template #toolbar>
        <period-bar :from="f.from" :to="f.to" @pick="pick">
          <select v-model="f.by" class="form-select" :aria-label="say('Show by', 'কীভাবে দেখবেন')" @change="load"><option value="source">{{ say("By place", "জায়গা অনুযায়ী") }}</option><option value="campaign">{{ say("By campaign", "ক্যাম্পেইন অনুযায়ী") }}</option></select>
        </period-bar>
      </template>
        <thead><tr><th>{{ f.by === "campaign" ? say("Campaign", "ক্যাম্পেইন") : say("Came from", "কোথা থেকে") }}</th><th v-for="c in cols" :key="c.key" class="num">{{ c.title }}</th><th class="num">{{ say("Sold", "বিক্রি") }}</th></tr></thead>
        <tbody>
          <tr v-for="r in rows" :key="r.name"><td><b>{{ name(r.name) }}</b></td><td v-for="c in cols" :key="c.key" class="num">{{ r[c.key] }}</td><td class="num"><b>{{ tk(r.sold) }}</b></td></tr>
          <tr v-if="rows.length > 1" class="sum"><td>{{ say("Total", "মোট") }}</td><td v-for="c in cols" :key="c.key" class="num">{{ sum(c.key) }}</td><td class="num">{{ tk(sum("sold")) }}</td></tr>
        </tbody>
    </list-card>
    <p class="hint mt-2">{{ say("“Sold” is the money of delivered orders, without what came back. Orders of the shop counter are not here.", "“বিক্রি” মানে ডেলিভারি হওয়া অর্ডারের টাকা, ফেরত বাদে। দোকানে POS-এ বিক্রি এখানে নেই।") }}</p>

    <section>
      <h2>{{ say("Link for an ad", "বিজ্ঞাপনের লিংক বানান") }}</h2>
      <p class="hint">{{ say("Use this link in the ad, so its orders show above under this name.", "বিজ্ঞাপনে এই লিংক দিন, তাহলে সেখান থেকে আসা অর্ডার উপরে এই নামে দেখা যাবে।") }}</p>
      <div class="two">
        <label class="iv-lab">{{ say("Page to open", "কোন পেজ খুলবে") }}<input v-model.trim="link.page" class="form-control" :placeholder="origin" /></label>
        <label class="iv-lab">{{ say("Where the ad runs", "কোথায় বিজ্ঞাপন দিচ্ছেন") }}<select v-model="link.source" class="form-control"><option v-for="s in ['facebook', 'instagram', 'tiktok', 'google', 'youtube', 'whatsapp']" :key="s" :value="s">{{ NAMES[s] }}</option></select></label>
        <label class="iv-lab">{{ say("Name of the campaign", "ক্যাম্পেইনের নাম") }}<input v-model.trim="link.campaign" class="form-control" maxlength="80" placeholder="eid-offer" /></label>
      </div>
      <div class="made"><input class="form-control" readonly :value="made || say('This is not a page of your website', 'এটা আপনার ওয়েবসাইটের পেজ নয়')" :aria-label="say('The link', 'লিংক')" @focus="$event.target.select()" /><button type="button" class="btn btn-primary" :disabled="!made" @click="copy">{{ say("Copy", "কপি") }}</button></div>
    </section>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import PeriodBar from "../../AccountManagement/Books/PeriodBar.vue";
import { get, month, now, say, tk } from "../../AccountManagement/Books/books.js";

const f = reactive({ from: month(0)[0], to: now(), by: "source" });
const [rows, ready] = [ref([]), ref(false)];
const load = () => get("/marketing/report", f).then((d) => (rows.value = d.rows)).catch(() => {}).finally(() => (ready.value = true));
load();
const pick = (from, to) => (Object.assign(f, { from, to }), load());
const cols = computed(() => [{ key: "orders", title: say("Orders", "অর্ডার") }, { key: "waiting", title: say("Not finished", "চলছে") }, { key: "delivered", title: say("Delivered", "ডেলিভারি") }, { key: "returned", title: say("Returned", "ফেরত") }, { key: "cancelled", title: say("Cancelled", "বাতিল") }]);
const sum = (key) => rows.value.reduce((n, r) => n + r[key], 0);
const NAMES = { facebook: "Facebook", instagram: "Instagram", tiktok: "TikTok", google: "Google", youtube: "YouTube", whatsapp: "WhatsApp" };
const name = (k) => (k === "direct" ? say("Not known (came directly)", "জানা নেই (সরাসরি এসেছেন)") : (f.by === "source" && NAMES[k]) || k);

const origin = window.location.origin;
const link = reactive({ page: `${origin}/`, source: "facebook", campaign: "" });
const made = computed(() => {
  try {
    const u = new URL(link.page || "/", origin);
    if (u.origin !== origin) return "";
    u.searchParams.set("utm_source", link.source);
    link.campaign ? u.searchParams.set("utm_campaign", link.campaign) : u.searchParams.delete("utm_campaign");
    return u.href;
  } catch {
    return "";
  }
});
const copy = () => navigator.clipboard?.writeText(made.value).then(() => window.s_alert(say("Copied", "কপি হয়েছে")));
</script>

<style scoped>
.two { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0 16px; }
.made { display: flex; gap: 8px; }
.made input { min-width: 0; flex: 1; }
</style>
