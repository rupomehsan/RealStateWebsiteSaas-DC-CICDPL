<template>
  <div class="su-wrap">
    <div class="su-card">
      <div class="su-head">
        <h1>{{ $t("৫ মিনিটে নিজের রিয়েল এস্টেট ওয়েবসাইট খুলুন") }}</h1>
        <p>{{ $t("ফ্রি ট্রায়াল দিয়ে শুরু করুন। শুরুতে কোনো পেমেন্ট লাগবে না।") }}</p>
        <ol class="su-steps">
          <li :class="{ on: step >= 1 }">{{ $t("প্ল্যান") }}</li>
          <li :class="{ on: step >= 2 }">{{ $t("ওয়েবসাইটের তথ্য") }}</li>
          <li :class="{ on: step >= 3 }">{{ $t("ভেরিফাই") }}</li>
        </ol>
      </div>

      <div v-if="error" class="su-alert err">{{ error }}</div>

      <!-- Step 1: plan -->
      <section v-if="step === 1">
        <div class="su-toggle">
          <button :class="{ on: form.billing_cycle === 'monthly' }" @click="form.billing_cycle = 'monthly'">{{ $t("মাসিক") }}</button>
          <button :class="{ on: form.billing_cycle === 'yearly' }" @click="form.billing_cycle = 'yearly'">{{ freeMonths ? $t("বাৎসরিক ({n} মাস ফ্রি)", { n: freeMonths }) : $t("বাৎসরিক") }}</button>
          <button v-if="plans.some(sellsLifetime)" :class="{ on: form.billing_cycle === 'lifetime' }" @click="chooseLifetime">{{ $t("আজীবন") }}</button>
        </div>
        <div class="su-plans">
          <button v-for="p in shownPlans" :key="p.slug" class="su-plan" :class="{ on: form.plan === p.slug }" @click="form.plan = p.slug">
            <img v-if="p.package" :src="`/saas/package-${p.package}.svg`" alt="" width="240" height="150" />
            <b>{{ p.name }}</b>
            <span>{{ words(p.tagline) }}</span>
            <span class="su-price">৳{{ Number(priceOf(p)).toLocaleString("en-US") }}<small>{{ form.billing_cycle === "lifetime" ? " " + $t("একবারই") : "/" + $t(form.billing_cycle === "yearly" ? "বছর" : "মাস") }}</small></span>
            <small v-if="p.trial_days > 0">{{ $t("{n} দিন ফ্রি ট্রায়াল", { n: p.trial_days }) }}</small>
            <ul>
              <li>{{ $t("প্রপার্টি আর ইনকোয়ারিতে কোনো সীমা নেই") }}</li>
              <li v-if="p.limits?.custom_domain">{{ $t("নিজের ডোমেইন") }}</li>
            </ul>
          </button>
        </div>
        <button class="su-btn" :disabled="!form.plan" @click="step = 2">{{ $t("পরের ধাপ →") }}</button>
      </section>

      <!-- Step 2: shop + owner -->
      <form v-else-if="step === 2" @submit.prevent="toVerify">
        <label>{{ $t("ওয়েবসাইটের নাম") }}</label>
        <input v-model="form.shop_name" required maxlength="150" @input="autoSlug" />
        <fieldset v-if="canOwnDomain" class="su-choice">
          <legend>{{ $t("ওয়েবসাইটের ঠিকানা কোনটা হবে?") }}</legend>
          <label :class="{ on: !ownDomain }"><input v-model="ownDomain" type="radio" name="address" :value="false" />
            <span><b>{{ $t("ফ্রি ঠিকানা নেব") }}</b><small>yourname.{{ baseDomain }}</small></span></label>
          <label :class="{ on: ownDomain }"><input v-model="ownDomain" type="radio" name="address" :value="true" />
            <span><b>{{ $t("আমার নিজের ডোমেইন আছে") }}</b><small>yourname.com, yourname.info, yourname.com.bd</small></span></label>
        </fieldset>

        <template v-if="usesDomain">
          <label for="su-domain">{{ $t("আপনার ডোমেইন") }}</label>
          <input id="su-domain" v-model.trim="form.domain" required maxlength="191" placeholder="yourname.com" autocapitalize="none" spellcheck="false" @input="checkDomain" />
          <small v-if="domainMsg" :class="domainOk ? 'ok' : 'bad'">{{ domainMsg }}</small>
          <small v-else class="su-hint">{{ $t("পুরোটা লিখুন, শেষের .com, .info বা .com.bd সহ।") }}</small>
        </template>

        <label for="su-slug">{{ $t(usesDomain ? "ডোমেইন যুক্ত হওয়ার আগে ওয়েবসাইট চলবে এই ঠিকানায়" : "ওয়েবসাইটের ঠিকানা") }}</label>
        <div class="su-slug">
          <input id="su-slug" v-model="form.slug" required maxlength="40" autocapitalize="none" spellcheck="false" @input="slugTouched = true; checkSlug()" />
          <span>.{{ baseDomain }}</span>
        </div>
        <div v-if="typedDomain" class="su-alert su-ask">
          <span>{{ $t("{domain} কি আপনার নিজের ডোমেইন?", { domain: typedDomain }) }}</span>
          <button type="button" class="su-btn" @click="useTypedDomain">{{ $t("হ্যাঁ, আমার ডোমেইন") }}</button>
        </div>
        <small v-else-if="slugMsg" :class="slugOk ? 'ok' : 'bad'">{{ slugMsg }}</small>
        <p v-if="usesDomain" class="su-hint">{{ $t("ওয়েবসাইট সাথে সাথে চালু হবে। তারপর অ্যাডমিনে দেখানো DNS রেকর্ডগুলো বসালে আপনার ডোমেইনেও চলবে।") }}</p>
        <div class="su-row">
          <div><label>{{ $t("আপনার নাম") }}</label><input v-model="form.owner_name" required maxlength="30" /></div>
          <div><label>{{ $t("মোবাইল") }}</label><input v-model="form.phone" required maxlength="20" /></div>
        </div>
        <label>{{ $t("ইমেইল") }}</label>
        <input v-model="form.email" type="email" required maxlength="150" />
        <div class="su-row">
          <div><label>{{ $t("পাসওয়ার্ড") }}</label><input v-model="form.password" type="password" required minlength="8" autocomplete="new-password" /></div>
          <div><label>{{ $t("আবার পাসওয়ার্ড") }}</label><input v-model="form.password_confirmation" type="password" required minlength="8" autocomplete="new-password" /></div>
        </div>
        <label class="su-terms"><input v-model="form.accept_terms" type="checkbox" required />
          <span>{{ $t("আমি নিচের নীতিমালা মেনে নিচ্ছি:") }}
            <a href="/terms" target="_blank">{{ $t("শর্তাবলি") }}</a>, <a href="/privacy" target="_blank">{{ $t("গোপনীয়তা নীতি") }}</a>, <a href="/refund" target="_blank">{{ $t("রিফান্ড নীতি") }}</a></span></label>
        <div class="su-actions">
          <button type="button" class="su-btn ghost" @click="step = 1">{{ $t("← আগে") }}</button>
          <button class="su-btn" :disabled="busy || !slugOk || (usesDomain && !domainOk)">{{ busy ? $t("অপেক্ষা করুন…") : $t("ইমেইলে কোড পাঠান →") }}</button>
        </div>
      </form>

      <!-- Step 3: OTP -->
      <form v-else @submit.prevent="register">
        <p>{{ $t("{email} ঠিকানায় ৬ অঙ্কের একটি কোড পাঠানো হয়েছে।", { email: form.email }) }}</p>
        <p v-if="devOtp" class="su-alert">{{ $t("লোকাল ডেভেলপমেন্ট: কোড হলো") }} <b>{{ devOtp }}</b></p>
        <label>{{ $t("কোড") }}</label>
        <input v-model="form.otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required class="su-otp" />
        <div class="su-actions">
          <button type="button" class="su-btn ghost" :disabled="busy" @click="sendOtp">{{ $t("আবার পাঠান") }}</button>
          <button class="su-btn" :disabled="busy">{{ busy ? $t("ওয়েবসাইট তৈরি হচ্ছে…") : $t("ওয়েবসাইট তৈরি করুন 🚀") }}</button>
        </div>
      </form>
    </div>
  </div>
</template>

<script>
import { addMessages, locale, t } from "../../Shared/i18n.js";

// What was typed survives a reload (the language links in the header reload the page). Never passwords or the code.
const DRAFT = "signup_draft";
const KEPT = ["plan", "billing_cycle", "shop_name", "slug", "domain", "owner_name", "phone", "email"];
const stored = () => { try { return JSON.parse(sessionStorage.getItem(DRAFT)) || {}; } catch { return {}; } };

export default {
  props: { plans: { type: Array, default: () => [] }, baseDomain: { type: String, default: "" }, freeMonths: { type: Number, default: 0 }, texts: { type: Object, default: () => ({}) } },
  setup(props) {
    // Texts come from the server: the originals (lang/en.json) with the platform owner's changes
    Object.entries(props.texts).forEach(([code, dict]) => addMessages(code, dict));
    return { locale };
  },
  data() {
    return {
      step: 1, busy: false, error: "", devOtp: "", slugMsg: "", slugOk: false, slugTouched: false, slugTimer: null,
      ownDomain: false, domainOk: false, domainMsg: "", domainTimer: null,
      form: {
        // ?plan=medium from the marketing page pre-selects that plan
        plan: this.plans.some((p) => p.slug === new URLSearchParams(location.search).get("plan"))
          ? new URLSearchParams(location.search).get("plan")
          : (this.plans.find((p) => p.is_featured)?.slug || this.plans[0]?.slug || ""),
        billing_cycle: "monthly",
        shop_name: "", slug: "", domain: "", owner_name: "", phone: "", email: "", password: "", password_confirmation: "", otp: "", accept_terms: false,
      },
    };
  },
  computed: {
    shownPlans() {
      return this.form.billing_cycle === "lifetime" ? this.plans.filter(this.sellsLifetime) : this.plans;
    },
    /** The chosen plan allows an own domain */
    canOwnDomain() {
      return Boolean(this.plans.find((p) => p.slug === this.form.plan)?.limits?.custom_domain);
    },
    usesDomain() {
      return this.canOwnDomain && this.ownDomain;
    },
    /** A whole domain typed in the free address box ("notunghor.com") */
    typedDomain() {
      const typed = this.form.slug.trim().toLowerCase().replace(/^[a-z]+:\/\//, "").replace(/\/.*$/, "");
      return this.canOwnDomain && !this.ownDomain && /^([a-z0-9-]+\.)+[a-z]{2,}$/.test(typed) ? typed : "";
    },
  },
  created() {
    const { form = {}, reloaded, step, ...rest } = stored();
    const plan = this.form.plan;
    Object.assign(this.form, form);
    // A plan button on the site wins over the plan chosen before
    if (!this.plans.some((p) => p.slug === form.plan) || (!reloaded && new URLSearchParams(location.search).has("plan"))) this.form.plan = plan;
    if (!this.shownPlans.some((p) => p.slug === this.form.plan)) this.form.billing_cycle = "monthly";
    this.ownDomain = Boolean(rest.ownDomain);
    this.slugTouched = Boolean(rest.slugTouched);
    if (reloaded && step > 1) this.step = 2;                    // the passwords have to be typed again
    if (this.form.slug) this.checkSlug();
    if (this.form.domain) this.checkDomain();
    this.saveDraft(false);
    this.$watch(() => [this.form, this.ownDomain, this.step], () => this.saveDraft(false), { deep: true });
  },
  mounted() {
    document.querySelectorAll("nav .lang a").forEach((a) => a.addEventListener("click", () => this.saveDraft(true)));
  },
  methods: {
    sellsLifetime: (p) => Number(p.price_lifetime) > 0,
    priceOf(p) {
      return { yearly: p.price_yearly, lifetime: p.price_lifetime }[this.form.billing_cycle] ?? p.price_monthly;
    },
    chooseLifetime() {
      this.form.billing_cycle = "lifetime";
      if (!this.shownPlans.some((p) => p.slug === this.form.plan)) this.form.plan = this.shownPlans[0].slug;
    },
    saveDraft(reloaded) {
      const form = Object.fromEntries(KEPT.map((k) => [k, this.form[k]]));
      try {
        sessionStorage.setItem(DRAFT, JSON.stringify({ form, ownDomain: this.ownDomain, slugTouched: this.slugTouched, step: this.step, reloaded }));
      } catch { /* private mode */ }
    },
    useTypedDomain() {
      this.form.domain = this.typedDomain;
      this.ownDomain = true;
      this.slugTouched = false;
      this.checkDomain();
    },
    checkDomain() {
      clearTimeout(this.domainTimer);
      this.domainOk = false;
      this.domainMsg = "";
      if (!this.form.domain) return;
      this.domainTimer = setTimeout(async () => {
        const asked = this.form.domain;
        try {
          const { data } = await this.api("check-domain?domain=" + encodeURIComponent(asked));
          if (asked !== this.form.domain) return;               // typed on meanwhile
          this.domainOk = data.available;
          this.domainMsg = data.message;
          if (data.available && !this.slugTouched) {
            this.form.slug = this.slugOf(data.domain.replace(/^www\./, "").split(".")[0]);
            this.checkSlug();
          }
        } catch (e) {
          this.domainMsg = e.message;
        }
      }, 400);
    },
    slugOf: (name) => name.toLowerCase().normalize("NFKD").replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "").slice(0, 40),
    /** {bn, en} written by the platform owner: this language, or the other one when it is empty */
    words(value) {
      return value?.[locale.value] || value?.[locale.value === "en" ? "bn" : "en"] || "";
    },
    async api(path, body) {
      const res = await fetch("/api/saas/" + path, {
        method: body ? "POST" : "GET",
        headers: { Accept: "application/json", "Content-Type": "application/json", "X-Lang": locale.value },
        body: body ? JSON.stringify(body) : undefined,
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        const first = data.errors ? Object.values(data.errors).flat()[0] : null;
        throw new Error(first || data.message || t("কিছু একটা সমস্যা হয়েছে"));
      }
      return data;
    },
    autoSlug() {
      if (this.slugTouched || (this.usesDomain && this.form.domain)) return;
      this.form.slug = this.slugOf(this.form.shop_name);
      this.checkSlug();
    },
    checkSlug() {
      clearTimeout(this.slugTimer);
      this.slugOk = false;
      if (!this.form.slug) { this.slugMsg = ""; return; }
      this.slugTimer = setTimeout(async () => {
        try {
          const { data } = await this.api("check-slug?slug=" + encodeURIComponent(this.form.slug));
          this.slugOk = data.available;
          this.slugMsg = data.available ? `✓ ${data.url}` : data.message;
        } catch (e) {
          this.slugMsg = e.message;
        }
      }, 350);
    },
    async sendOtp() {
      this.busy = true; this.error = "";
      try {
        const res = await this.api("signup/send-otp", { email: this.form.email });
        this.devOtp = res.data?.otp || "";
        return true;
      } catch (e) {
        this.error = e.message;
        return false;
      } finally {
        this.busy = false;
      }
    },
    async toVerify() {
      if (this.form.password !== this.form.password_confirmation) { this.error = t("দুটি পাসওয়ার্ড মেলেনি।"); return; }
      if (await this.sendOtp()) this.step = 3;
    },
    async register() {
      this.busy = true; this.error = "";
      try {
        const res = await this.api("signup", { ...this.form, domain: this.usesDomain ? this.form.domain : null });
        try { sessionStorage.removeItem(DRAFT); } catch { /* private mode */ }
        window.location.href = res.data.redirect;               // one-time login into the new shop
      } catch (e) {
        this.error = e.message;
        this.busy = false;
      }
    },
  },
};
</script>

<style scoped>
.su-wrap{background:radial-gradient(1200px 520px at 85% -10%,#d7f7ef 0%,transparent 60%),radial-gradient(900px 500px at -10% 10%,#e3ebff 0%,transparent 55%);padding:48px 22px 72px;font-size:16px;line-height:1.5}
.su-card{background:#fff;border:1px solid #e5eaf1;border-radius:20px;max-width:800px;margin:0 auto;padding:32px;box-shadow:0 24px 60px rgba(15,23,42,.1);color:#0f172a}
.su-card section{padding:0}
.su-head h1{font-size:26px;margin:0 0 6px}.su-head p{color:#64748b;margin:0 0 14px}
.su-steps{display:flex;gap:8px;list-style:none;padding:0;margin:0 0 18px}
.su-steps li{flex:1;text-align:center;padding:6px;border-radius:8px;background:#f1f5f9;color:#64748b;font-size:14px}
.su-steps li.on{background:#e6fffa;color:#0f766e;font-weight:600}
.su-toggle{display:flex;gap:6px;margin-bottom:12px}
.su-toggle button,.su-plan{font-family:inherit;cursor:pointer}
.su-toggle button{border:1px solid #cbd5e1;background:#fff;border-radius:99px;padding:5px 14px}
.su-toggle button.on{background:#0f766e;color:#fff;border-color:#0f766e}
.su-plans{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px}
.su-plan{text-align:left;border:2px solid #e2e8f0;background:#fff;border-radius:14px;padding:14px;display:flex;flex-direction:column;gap:4px}
.su-plan img{width:100%;height:auto;border-radius:8px;margin-bottom:4px}
.su-plan.on{border-color:#0f766e;background:#f0fdfa}
.su-price{font-size:24px;font-weight:700;color:#0f766e}.su-price small{font-size:13px;color:#64748b}
.su-plan ul{padding-left:18px;margin:6px 0 0;color:#475569;font-size:13.5px}
label{display:block;font-size:14px;color:#475569;margin:10px 0 4px}
input{width:100%;border:1px solid #cbd5e1;border-radius:10px;padding:10px 12px;font-size:15px;font-family:inherit;box-sizing:border-box}
.su-slug{display:flex;align-items:center;border:1px solid #cbd5e1;border-radius:10px;overflow:hidden}
.su-slug input{border:0;border-radius:0}.su-slug span{padding:0 12px;color:#64748b;background:#f8fafc;align-self:stretch;display:flex;align-items:center}
small.ok{color:#15803d}small.bad{color:#b91c1c}
.su-hint{color:#64748b;font-size:13.5px}p.su-hint{margin:6px 0 0}
.su-choice{border:0;padding:0;margin:10px 0 0;display:grid;grid-template-columns:1fr 1fr;gap:10px;min-width:0}
.su-choice legend{font-size:14px;color:#475569;margin-bottom:4px;padding:0}
.su-choice label{display:flex;gap:10px;align-items:flex-start;margin:0;border:2px solid #e2e8f0;border-radius:12px;padding:11px 12px;cursor:pointer;color:#0f172a;min-width:0}
.su-choice label.on{border-color:#0f766e;background:#f0fdfa}
.su-choice input{width:auto;flex:none;margin:4px 0 0;accent-color:#0f766e}
.su-choice span{min-width:0}.su-choice small{display:block;color:#64748b;overflow-wrap:anywhere}
.su-ask{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;overflow-wrap:anywhere}
.su-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.su-actions{display:flex;justify-content:space-between;margin-top:18px;gap:10px}
.su-btn{background:#0f766e;color:#fff;border:0;border-radius:10px;padding:11px 20px;font-size:15px;font-family:inherit;cursor:pointer}
.su-btn:disabled{opacity:.5;cursor:not-allowed}.su-btn.ghost{background:#fff;color:#0f766e;border:1px solid #0f766e}
.su-alert{background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:10px 12px;margin:10px 0}
.su-alert.err{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.su-terms{display:flex;gap:8px;align-items:flex-start;margin-top:14px;font-size:14px}.su-terms input{width:auto;margin-top:5px}.su-terms a{color:#0f766e;text-decoration:underline}
.su-otp{font-size:24px;letter-spacing:8px;text-align:center;max-width:220px}
@media (max-width:600px){.su-row,.su-choice{grid-template-columns:1fr}.su-card{padding:20px}.su-wrap{padding:28px 14px 48px}}
</style>
