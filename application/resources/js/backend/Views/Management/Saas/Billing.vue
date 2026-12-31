<template>
  <div class="py-3">
    <h4 class="mb-3">বিলিং ও সাবস্ক্রিপশন</h4>
    <div v-if="paymentNotice" class="alert" :class="paymentNotice.cls">{{ paymentNotice.text }}</div>
    <div v-if="!b" class="text-muted">লোড হচ্ছে…</div>
    <template v-else>
      <!-- Where the website stands -->
      <div class="card mb-3"><div class="card-body bl-now">
        <div>
          <h5 class="mb-1">{{ b.subscription?.plan?.name || "—" }} <span class="badge" :class="badge(b.status)">{{ label(b.status) }}</span></h5>
          <p v-if="b.lifetime" class="bl-main text-success"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <span>আজীবনের জন্য চালু, আর কোনো বিল হবে না।</span></p>
          <p v-else-if="review" class="bl-main"><i class="fa-regular fa-clock" aria-hidden="true"></i> <span>আপনার পেমেন্ট যাচাই করা হচ্ছে।</span></p>
          <template v-else-if="paidUp">
            <p class="bl-main text-success"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <span>পেমেন্ট করা আছে, মেয়াদ</span> <b translate="no">{{ day(b.subscription.current_period_end) }}</b></p>
            <p class="small text-muted mb-0"><span>পরের পেমেন্ট দেওয়া যাবে এই তারিখ থেকে:</span> <span translate="no">{{ day(b.renew_from) }}</span></p>
          </template>
          <p v-else class="bl-main"><span>মেয়াদ শেষ:</span> <b translate="no">{{ day(b.subscription?.current_period_end) }}</b></p>
          <div v-if="b.subscription?.next_plan" class="small mt-1">{{ date(b.subscription.plan_changes_at) }} তারিখে <b>{{ b.subscription.next_plan.name }}</b> প্ল্যান চালু হবে।
            <button class="btn btn-link btn-sm p-0" @click="keepPlan">এখনকার প্ল্যানই রাখুন</button></div>
          <div v-if="b.subscription?.cancel_at" class="small text-danger mt-1">{{ date(b.subscription.cancel_at) }} তারিখে বাতিল হবে
            <button class="btn btn-link btn-sm p-0" @click="resume">বাতিল তুলে নিন</button></div>
        </div>
        <dl class="bl-use">
          <div v-for="u in usageRows" :key="u.key"><dt>{{ u.label }}</dt><dd>{{ u.used }}</dd></div>
        </dl>
      </div></div>

      <!-- Pay: what is due, where to send it, and the TrxID -->
      <div v-if="review" class="card mb-3 border-info"><div class="card-body">
        <h5 class="mb-1">পেমেন্ট যাচাই চলছে</h5>
        <p class="mb-1"><b>৳{{ money(review.amount) }}</b> · <span>Transaction ID</span> <b translate="no">{{ review.payment_submission?.transaction_id }}</b></p>
        <p class="small text-muted mb-0">তথ্য জমা হয়েছে, আর কিছু করতে হবে না। মিলিয়ে দেখে আমরা চালু করে দেব।</p>
      </div></div>
      <div v-else-if="open || payNow" id="pay" class="card mb-3 border-warning">
        <div class="card-header"><h5 class="card-title mb-0">পেমেন্ট করুন</h5></div>
        <div class="card-body">
          <template v-if="open">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
              <div><div class="fs-4 fw-bold">৳{{ money(open.amount) }}</div><div class="small text-muted">{{ open.plan?.name }} · {{ CYCLES[open.billing_cycle]?.name }}<template v-if="open.kind !== 'upgrade'"> · <span translate="no">{{ period(open) }}</span></template></div></div>
              <div class="small text-muted"><div translate="no">{{ open.invoice_number }}</div><div>শেষ তারিখ: {{ date(open.due_date) }}</div></div>
            </div>

            <button v-if="info.online" class="btn btn-success mb-3" :disabled="redirecting" @click="payOnline">
              {{ redirecting ? "গেটওয়েতে নিয়ে যাওয়া হচ্ছে…" : "অনলাইনে পেমেন্ট করুন (কার্ড / bKash / নগদ)" }}
            </button>

            <template v-if="ways.length">
              <p class="mb-2"><b>১. নিচের যেকোনো একটিতে টাকা পাঠান</b></p>
              <div class="row g-2 mb-3">
                <div v-for="w in ways" :key="w.key" class="col-sm-6 col-lg-4">
                  <label class="border rounded p-3 h-100 w-100 d-block" :class="{ 'border-primary': payment.method === w.key }" style="cursor: pointer">
                    <span class="d-flex align-items-center gap-2"><input v-model="payment.method" type="radio" name="way" :value="w.key" /> <b>{{ w.label }}</b></span>
                    <template v-if="w.number">
                      <span class="d-flex align-items-center gap-2 mt-1"><span class="fs-6 fw-bold" translate="no">{{ w.number }}</span><button type="button" class="btn btn-light btn-sm py-0" @click.prevent="copy(w.number)">কপি</button></span>
                      <small class="text-muted">{{ TYPES[w.type] }}</small>
                    </template>
                    <span v-else class="small d-block mt-1" style="white-space: pre-line" translate="no">{{ w.text }}</span>
                  </label>
                </div>
              </div>
              <p v-if="info.note" class="small text-muted" translate="no">{{ info.note }}</p>

              <p class="mb-2"><b>২. টাকা পাঠানোর পর Transaction ID জমা দিন</b></p>
              <form class="row g-2" @submit.prevent="pay">
                <div class="col-md-5"><input v-model.trim="payment.transaction_id" class="form-control" placeholder="Transaction ID" aria-label="Transaction ID" maxlength="100" required /></div>
                <div class="col-md-4"><input v-model.trim="payment.sender_number" class="form-control" placeholder="যে নম্বর থেকে পাঠিয়েছেন" aria-label="যে নম্বর থেকে পাঠিয়েছেন" maxlength="30" /></div>
                <div class="col-md-3"><button class="btn btn-primary w-100">জমা দিন</button></div>
              </form>
              <p class="small text-muted mt-2 mb-0">৩. আমরা মিলিয়ে দেখে নিশ্চিত করলেই প্ল্যান চালু হবে।</p>
            </template>
            <div v-else-if="!info.online" class="alert alert-warning mb-0">
              <div>পেমেন্টের নম্বর এখনো দেওয়া হয়নি। পেমেন্ট করতে আমাদের সাথে যোগাযোগ করুন।
                <span v-for="line in [info.contact.phone, info.contact.whatsapp, info.contact.email].filter(Boolean)" :key="line" class="d-block fw-bold" translate="no">{{ line }}</span></div>
            </div>
          </template>

          <template v-else>
            <p class="mb-2">{{ b.status === "trialing" ? "ফ্রি ট্রায়াল শেষ হওয়ার আগেই পেমেন্ট করতে পারেন, বাকি দিনগুলো নষ্ট হবে না।" : "ওয়েবসাইট চালু রাখতে পেমেন্ট করুন।" }}</p>
            <div class="d-flex flex-wrap gap-2">
              <button v-for="c in cyclesOf(currentPlan)" :key="c" class="btn btn-primary" @click="checkout(currentPlan, c)">{{ CYCLES[c].name }} ৳{{ money(currentPlan[CYCLES[c].price]) }}</button>
            </div>
            <p class="small text-muted mt-2 mb-0">অন্য প্ল্যান চাইলে নিচে থেকে বেছে নিন।</p>
          </template>
        </div>
      </div>

      <div class="card mb-3"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="mb-0">প্ল্যান বেছে নিন</h6>
          <div class="btn-group btn-group-sm">
            <button v-for="c in cycles" :key="c" class="btn" :class="cycle === c ? 'btn-primary' : 'btn-outline-primary'" @click="cycle = c">{{ CYCLES[c].name }}</button>
          </div>
        </div>
        <div class="row g-3">
          <div v-for="p in shownPlans" :key="p.id" class="col-md-4">
            <div class="border rounded p-3 h-100" :class="{ 'border-primary': p.slug === ($route.query.plan || b.subscription?.plan?.slug) }">
              <h6>{{ p.name }}</h6>
              <div class="fs-4 fw-bold">৳{{ money(p[CYCLES[cycle].price]) }}<small class="text-muted fs-6 ms-1">{{ CYCLES[cycle].per }}</small></div>
              <ul class="small text-muted ps-3 my-2">
                <li v-if="p.limits?.custom_domain">কাস্টম ডোমেইন</li>
              </ul>
              <div v-if="b.lifetime && isCurrent(p)" class="small text-success">আজীবনের জন্য চালু</div>
              <div v-else-if="isCurrent(p) && paidUp && cycle !== 'lifetime'" class="small text-success"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <span>এই প্ল্যান চালু আছে</span></div>
              <div v-else-if="review" class="small text-muted">পেমেন্ট যাচাই চলছে</div>
              <button v-else-if="isCurrent(p) || !canChange || (cycle === 'lifetime' && !b.lifetime)" class="btn btn-sm btn-primary w-100" @click="checkout(p, cycle)">{{ isCurrent(p) ? "এই প্ল্যানে পেমেন্ট করুন" : "এই প্ল্যানে চালু করুন" }}</button>
              <button v-else class="btn btn-sm btn-primary w-100" :disabled="b.subscription?.next_plan?.id === p.id" @click="changePlan(p)">{{ changeLabel(p) }}</button>
            </div>
          </div>
        </div>
      </div></div>

      <!-- Which month was paid, when and how -->
      <div class="card"><div class="card-body">
        <h6 class="mb-3">পেমেন্টের তালিকা</h6>
        <p v-if="!history.length" class="text-muted mb-0">এখনো কোনো পেমেন্ট নেই</p>
        <div v-else class="table-responsive">
          <table class="table mb-0 bl-list">
            <thead><tr><th>কোন মাসের</th><th>প্ল্যান</th><th>টাকা</th><th>কীভাবে দিয়েছেন</th><th>কবে দিয়েছেন</th><th>অবস্থা</th></tr></thead>
            <tbody>
              <tr v-for="i in history" :key="i.id">
                <td><b translate="no">{{ i.kind === "upgrade" ? day(i.period_start) : period(i) }}</b>
                  <small v-if="i.period_end" class="d-block text-muted" translate="no">{{ date(i.period_start) }} – {{ date(i.period_end) }}</small></td>
                <td>{{ i.plan?.name }} <small class="d-block text-muted">{{ i.kind === "upgrade" ? "আপগ্রেড" : CYCLES[i.billing_cycle]?.name }}</small></td>
                <td>৳{{ money(i.amount) }}</td>
                <td><span>{{ how(i) }}</span> <small class="d-block text-muted" translate="no">{{ i.transaction_id || i.payment_submission?.transaction_id }}</small></td>
                <td translate="no">{{ i.paid_at || i.submitted_at ? date(i.paid_at || i.submitted_at) : "—" }}</td>
                <td><span class="badge" :class="state(i).cls">{{ state(i).text }}</span> <small class="d-block text-muted" translate="no">{{ i.invoice_number }}</small>
                  <small v-if="i.void_reason" class="d-block text-danger" style="max-width: 320px; overflow-wrap: anywhere"><b>কারণ:</b> <span translate="no">{{ t(i.void_reason) }}</span></small></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div></div>

      <p v-if="b.subscription && !b.subscription.cancel_at && b.status !== 'cancelled' && !b.lifetime" class="text-end mt-3 mb-0">
        <button class="btn btn-link btn-sm text-danger" @click="cancel">সাবস্ক্রিপশন বাতিল</button></p>
    </template>
  </div>
</template>

<script>
import axios from "axios";
import { saas_store } from "./saas_store.js";
import { locale, t } from "../../../plugins/i18n/index.js";

const LABELS = { trialing: "ট্রায়াল", active: "চালু", past_due: "বকেয়া", suspended: "বন্ধ", cancelled: "বাতিল", unpaid: "অপরিশোধিত", paid: "পরিশোধিত", void: "বাতিল" };

const CYCLES = {
  monthly: { name: "মাসিক", per: "/মাস", price: "price_monthly" },
  yearly: { name: "বাৎসরিক", per: "/বছর", price: "price_yearly" },
  lifetime: { name: "আজীবন", per: "একবারই", price: "price_lifetime" },
};
const TYPES = { personal: "Personal: Send Money করুন", merchant: "Merchant: Payment করুন", agent: "Agent: Cash Out করুন" };

export default {
  data: () => ({ CYCLES, TYPES, b: null, cycle: "monthly", redirecting: false, payment: { method: "bkash", transaction_id: "", sender_number: "" } }),
  computed: {
    paymentNotice() {
      const p = this.$route.query.payment;
      return {
        success: { cls: "alert-success", text: "পেমেন্ট সফল হয়েছে, সাবস্ক্রিপশন চালু ✓" },
        pending: { cls: "alert-info", text: "পেমেন্ট যাচাই হচ্ছে। কয়েক মিনিটের মধ্যে চালু হবে।" },
        failed: { cls: "alert-danger", text: "পেমেন্ট হয়নি। আবার চেষ্টা করুন।" },
        cancelled: { cls: "alert-warning", text: "পেমেন্ট বাতিল করা হয়েছে।" },
      }[p] || null;
    },
    open() {
      return this.b?.invoices.find((i) => i.can_pay) || null;
    },
    /** Handed in, and we have not looked at it yet */
    review() {
      return this.b.invoices.find((i) => i.status === "unpaid" && i.submitted_at) || null;
    },
    paidUp() {
      return this.b.status === "active" && !this.b.can_renew;
    },
    /** Payments made, being checked or refused, and the one to pay now; not the invoices that were replaced */
    history() {
      return this.b.invoices.filter((i) => i.status === "paid" || i.submitted_at || i.can_pay);
    },
    info() {
      return this.b.payment_info;
    },
    /** Every way to send money by hand */
    ways() {
      return [...this.info.methods, ...(this.info.bank ? [{ key: "bank", label: "ব্যাংক", text: this.info.bank }] : [])];
    },
    currentPlan() {
      return this.b.plans.find((p) => p.id === this.b.subscription?.plan_id);
    },
    /** Nothing is due yet, but the owner may want to pay now */
    payNow() {
      return Boolean(this.currentPlan && !this.b.lifetime && ["trialing", "past_due", "suspended", "cancelled"].includes(this.b.status));
    },
    cycles() {
      return Object.keys(CYCLES).filter((c) => (this.b.lifetime ? c === "lifetime" : this.b.plans.some((p) => this.cyclesOf(p).includes(c))));
    },
    shownPlans() {
      return this.b.plans.filter((p) => this.cyclesOf(p).includes(this.cycle) || (this.b.lifetime && this.isCurrent(p)));
    },
    /** Suspended or cancelled shops first pay to open again. */
    canChange() {
      return ["trialing", "active", "past_due"].includes(this.b.subscription?.status);
    },
    usageRows() {
      const u = this.b.usage;
      return [
        { key: "p", label: "প্রোডাক্ট", used: u.products },
        { key: "o", label: "এ মাসের অর্ডার", used: u.orders_this_month },
        { key: "s", label: "ইউজার", used: u.staff },
        { key: "m", label: "স্টোরেজ (MB)", used: u.storage_mb },
      ];
    },
  },
  mounted() {
    this.load();
  },
  methods: {
    t,
    money: (n) => Number(n).toLocaleString("en-IN", { maximumFractionDigits: 2 }),
    label: (s) => LABELS[s] || s,
    badge: (s) => ({ active: "bg-success", paid: "bg-success", trialing: "bg-info", past_due: "bg-warning", unpaid: "bg-warning" }[s] || "bg-secondary"),
    day: (v) => (v ? new Date(v).toLocaleDateString(locale.value === "bn" ? "bn-BD" : "en-GB", { day: "numeric", month: "long", year: "numeric" }) : "—"),
    /** The month(s) an invoice pays for */
    period(i) {
      const month = (v) => new Date(v).toLocaleDateString(locale.value === "bn" ? "bn-BD" : "en-GB", { month: "long", year: "numeric" });
      if (i.billing_cycle === "lifetime") return locale.value === "bn" ? "আজীবন" : "Lifetime";
      return i.billing_cycle === "yearly" && i.period_end ? `${month(i.period_start)} – ${month(i.period_end)}` : month(i.period_end ? (new Date(i.period_start).getTime() + new Date(i.period_end).getTime()) / 2 : i.period_start); // the month most of it falls in
    },
    how(i) {
      const key = i.gateway || i.payment_submission?.method;
      return { bkash: "bKash", nagad: "Nagad", rocket: "Rocket", bank: "ব্যাংক", manual: "সরাসরি", free: "ফ্রি", sslcommerz: "অনলাইন" }[key] || key || "—";
    },
    state(i) {
      if (i.status === "paid") return { cls: "bg-success", text: "পরিশোধিত" };
      if (i.status === "void") return { cls: "bg-danger", text: "গ্রহণ হয়নি" };
      return i.submitted_at ? { cls: "bg-info", text: "যাচাই চলছে" } : { cls: "bg-warning", text: "বাকি" };
    },
    date: (v) => (v ? new Date(v).toLocaleDateString("en-GB") : "—"),
    async load() {
      this.b = (await axios.get("saas/billing")).data.data;
      this.cycle = this.cycles.includes(this.b.subscription?.billing_cycle) ? this.b.subscription.billing_cycle : this.cycles[0];
      if (!this.ways.some((w) => w.key === this.payment.method)) this.payment.method = this.ways[0]?.key || "";
      saas_store().load(true);
    },
    cyclesOf: (p) => Object.keys(CYCLES).filter((c) => c !== "lifetime" || Number(p.price_lifetime) > 0),
    async copy(text) {
      try {
        await navigator.clipboard.writeText(text);
        window.s_alert?.("কপি হয়েছে");
      } catch {
        window.s_alert?.(text, "info"); // no clipboard on plain http
      }
    },
    async checkout(p, cycle) {
      if (!(await window.s_confirm(t("{plan} ({cycle}): ৳{amount} এর ইনভয়েস তৈরি হবে।", { plan: p.name, cycle: t(CYCLES[cycle].name), amount: this.money(p[CYCLES[cycle].price]) })))) return;
      await axios.post("saas/billing/checkout", { plan: p.slug, billing_cycle: cycle });
      await this.load();
      if (!this.open) return;
      window.s_alert?.("ইনভয়েস তৈরি হয়েছে, এখন পেমেন্টের তথ্য দিন");
      document.getElementById("pay")?.scrollIntoView({ behavior: "smooth", block: "center" });
    },
    isCurrent(p) {
      return p.id === this.b.subscription?.plan_id;
    },
    isUpgrade(p) {
      return Number(p.price_monthly) > Number(this.b.subscription?.plan?.price_monthly || 0);
    },
    changeLabel(p) {
      if (this.b.subscription?.next_plan?.id === p.id) return "ঠিক করা আছে";
      return this.isUpgrade(p) ? "আপগ্রেড করুন" : "এই প্ল্যানে নামুন";
    },
    async changePlan(p) {
      const trial = this.b.subscription.status === "trialing";
      const what = this.b.lifetime
        ? "শুধু দামের পার্থক্যের ইনভয়েস হবে। পেমেন্ট হলেই নতুন প্ল্যান চালু।"
        : trial
        ? t("ট্রায়াল চলবে, এখনই {plan} প্ল্যান চালু হবে।", { plan: p.name })
        : this.isUpgrade(p)
          ? "বাকি দিনগুলোর জন্য শুধু দামের পার্থক্যের ইনভয়েস হবে। পেমেন্ট হলেই নতুন প্ল্যান চালু।"
          : "মেয়াদ শেষ হলে ছোট প্ল্যান চালু হবে। কোনো ডাটা মুছবে না।";
      if (!(await window.s_confirm(what))) return;
      const { data } = await axios.post("saas/billing/change-plan", { plan: p.slug });
      window.s_alert?.(data.message);
      if (data.data.result === "now") return window.location.reload(); // menus follow the new package
      await this.load();
    },
    async keepPlan() {
      const { data } = await axios.post("saas/billing/keep-plan");
      window.s_alert?.(data.message);
      await this.load();
    },
    async payOnline() {
      this.redirecting = true;
      try {
        const { data } = await axios.post(`saas/billing/invoices/${this.open.invoice_number}/pay-online`);
        window.location.href = data.data.url;
      } catch (e) {
        this.redirecting = false;
      }
    },
    async pay() {
      const { data } = await axios.post(`saas/billing/invoices/${this.open.invoice_number}/pay`, this.payment);
      window.s_alert?.(data.message);
      this.payment.transaction_id = "";
      await this.load();
    },
    async cancel() {
      if (!(await window.s_confirm("মেয়াদ শেষে সাবস্ক্রিপশন বাতিল হবে। নিশ্চিত?"))) return;
      await axios.post("saas/billing/cancel");
      await this.load();
    },
    async resume() {
      await axios.post("saas/billing/resume");
      await this.load();
    },
  },
};
</script>

<style scoped>
.bl-now { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 20px 40px; }
.bl-main { margin: 8px 0 4px; font-size: 1.05rem; }
.bl-use { display: flex; flex-wrap: wrap; gap: 10px 28px; margin: 0; }
.bl-use dt { font-size: 0.78rem; font-weight: 500; color: var(--text-light); }
.bl-use dd { margin: 0; font-size: 1.15rem; font-weight: 700; }
.bl-list td, .bl-list th { vertical-align: top; white-space: nowrap; }
</style>
