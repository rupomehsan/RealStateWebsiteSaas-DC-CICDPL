<template>
  <!-- Inside the platform panel its own bar already says this -->
  <div v-if="auth_info.impersonated && !framed" class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="alert">
    <span>আপনি প্ল্যাটফর্ম থেকে এই ওয়েবসাইটের মালিক হিসেবে ঢুকেছেন। যা বদলাবেন, ওয়েবসাইটেই বদলাবে।</span>
    <button type="button" class="btn btn-sm btn-light" @click="leave">প্ল্যাটফর্মে ফিরুন</button>
  </div>
  <div v-if="banner" class="alert d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" :class="banner.cls" role="alert">
    <span>{{ banner.text }}</span>
    <router-link v-if="banner.link" :to="banner.link" class="btn btn-sm btn-light">{{ banner.action }}</router-link>
  </div>
</template>

<script>
import { mapState } from "pinia";
import { t } from "../../../plugins/i18n/index.js";
import { is_framed } from "../../../utils/context.js";
import { saas_store } from "./saas_store.js";
import { auth_store } from "../../../GlobalStore/auth_store";

export default {
  data: () => ({ framed: is_framed }),
  computed: {
    ...mapState(saas_store, ["shop"]),
    ...mapState(auth_store, ["auth_info"]),
    banner() {
      const s = this.shop;
      if (!s) return null;
      if (s.pending_domain && this.$route.name !== "SaasDomains") {
        return { cls: "alert-info", text: t("আপনার ডোমেইন {domain} এখনো যুক্ত হয়নি, DNS রেকর্ড বসানো বাকি।", { domain: s.pending_domain }), link: { name: "SaasDomains" }, action: "কী করতে হবে দেখুন" };
      }
      if (this.$route.name === "SaasBilling") return null;
      if (s.status === "trialing") {
        return { cls: s.days_left <= 3 ? "alert-warning" : "alert-info", text: t("ফ্রি ট্রায়ালের আর {days} দিন বাকি ({plan} প্ল্যান)।", { days: s.days_left, plan: s.plan?.name || "" }), link: { name: "SaasBilling" }, action: "প্ল্যান বেছে নিন" };
      }
      if (s.status === "past_due") {
        return { cls: "alert-danger", text: "সাবস্ক্রিপশনের পেমেন্ট বাকি। দ্রুত পেমেন্ট না করলে ওয়েবসাইট বন্ধ হয়ে যাবে।", link: { name: "SaasBilling" }, action: "পেমেন্ট করুন" };
      }
      if (s.status === "suspended" || s.status === "cancelled") {
        return { cls: "alert-danger", text: "ওয়েবসাইট এখন বন্ধ আছে, অ্যাডমিন শুধু দেখা যাবে। পেমেন্ট করলেই আবার চালু হবে।", link: { name: "SaasBilling" }, action: "বিলিং" };
      }
      if (s.cancel_at) {
        return { cls: "alert-warning", text: t("সাবস্ক্রিপশন {date} তারিখে বাতিল হবে।", { date: new Date(s.cancel_at).toLocaleDateString("en-GB") }), link: { name: "SaasBilling" }, action: "বিলিং" };
      }
      return null;
    },
  },
  created() {
    saas_store().load();
  },
  methods: {
    leave() {
      localStorage.removeItem("auth_token");
      window.location.href = this.auth_info.platform_url;
    },
  },
};
</script>
