<template>
  <div class="platform-page">
    <page-header title="Dashboard" subtitle="All websites together.">
      <template #actions>
        <router-link :to="{ name: 'CreatePlatformShop' }" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add website</router-link>
      </template>
    </page-header>
    <div v-for="gap in gaps" :key="gap.tab" class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
      <span>{{ gap.text }}</span>
      <router-link class="btn btn-light btn-sm" :to="{ name: 'AllPlatformSettings', query: { tab: gap.tab } }">Open settings</router-link>
    </div>
    <div v-if="!m" class="card"><div class="card-body"><span class="skeleton"></span></div></div>
    <template v-else>
      <div class="pf-grid" style="margin-bottom:16px">
        <div class="pf-stat"><b>{{ taka(m.mrr) }}</b><span>Monthly income (MRR)</span></div>
        <div class="pf-stat"><b>{{ taka(m.revenue_this_month) }}</b><span>Collected this month</span></div>
        <div class="pf-stat"><b>{{ m.shops.total }}</b><span>Websites</span></div>
        <div class="pf-stat"><b>{{ m.signups_30d }}</b><span>New websites (30 days)</span></div>
        <div class="pf-stat"><b>{{ m.trial_conversion ?? "—" }}{{ m.trial_conversion !== null ? "%" : "" }}</b><span>Trial to paid</span></div>
        <div class="pf-stat"><b>{{ m.churn_30d ?? "—" }}{{ m.churn_30d !== null ? "%" : "" }}</b><span>Cancelled (30 days)</span></div>
        <div class="pf-stat"><b>{{ m.orders_30d }}</b><span>Inquiries (30 days)</span></div>
        <router-link :to="{ name: 'AllPlatformInvoice', query: { needs_review: 1 } }" class="pf-stat" style="text-decoration:none;color:inherit">
          <b :class="{ 'pf-warn': m.payments_to_review }">{{ m.payments_to_review }}</b><span>Payments to check</span>
        </router-link>
      </div>

      <h3 class="pf-title">Package demos</h3>
      <div class="pf-demos">
        <div v-for="demo in demos" :key="demo.id" class="pf-card">
          <img :src="`/saas/package-${demo.package}.svg`" alt="" width="240" height="150" />
          <div class="pf-row pf-between"><b>{{ demo.label }}</b><span class="pf-muted">{{ taka(demo.price) }}/month</span></div>
          <div class="pf-row">
            <a :href="demo.shop_url" target="_blank" rel="noopener" class="btn btn-light btn-sm">Website</a>
            <router-link class="btn btn-primary btn-sm" :to="{ name: 'AdminPlatformShop', params: { id: demo.id } }">Open admin</router-link>
          </div>
        </div>
        <p v-if="!demos.length" class="pf-muted">No demo websites yet. Run: php artisan db:seed</p>
      </div>

      <div class="pf-card">
        <h3 style="margin:0 0 10px">Websites by status</h3>
        <div class="pf-row">
          <span v-for="(n, s) in statusOnly" :key="s" class="d-inline-flex align-items-center gap-2 me-3"><status-badge :status="s" /> <b>{{ n }}</b></span>
        </div>
      </div>

      <div class="pf-card">
        <h3 style="margin:0 0 10px">Last 12 months</h3>
        <canvas ref="chart" height="90"></canvas>
      </div>
    </template>
  </div>
</template>

<script>
import { Chart, registerables } from "chart.js";
import api, { taka } from "./api.js";
import StatusBadge from "./components/StatusBadge.vue";

Chart.register(...registerables);

export default {
  components: { StatusBadge },
  data: () => ({ m: null, demos: [], gaps: [] }),
  computed: {
    statusOnly() {
      const { total, ...rest } = this.m.shops;
      return rest;
    },
  },
  async mounted() {
    const [metrics, demos, settings] = await Promise.all([api.get("metrics"), api.get("demo-shops"), api.get("settings")]);
    const { mail, payment } = settings.data.data;
    if (!mail.host) this.gaps.push({ tab: "mail", text: "E-mail is not set up yet: signup codes and reminders may not arrive." });
    if (!["online", "bank", "bkash", "nagad", "rocket"].some((key) => payment[key])) this.gaps.push({ tab: "payment", text: "Payment details are missing: customers cannot pay you yet." });
    this.demos = demos.data.data;
    this.m = metrics.data.data;
    await this.$nextTick();
    this.draw();
  },
  methods: {
    taka,
    draw() {
      if (!this.$refs.chart) return;
      // not reactive data: Chart.js breaks inside a Vue proxy
      this.chart = new Chart(this.$refs.chart, {
      type: "bar",
      data: {
        labels: this.m.chart.map((r) => r.month),
        datasets: [
          { type: "bar", label: "Income (৳)", data: this.m.chart.map((r) => r.revenue), backgroundColor: "#4f46e5", yAxisID: "y" },
          { type: "line", label: "New websites", data: this.m.chart.map((r) => r.signups), borderColor: "#d97706", yAxisID: "y1" },
        ],
      },
      options: { scales: { y: { beginAtZero: true }, y1: { beginAtZero: true, position: "right", grid: { drawOnChartArea: false } } } },
    });
    },
  },
  beforeUnmount() {
    this.chart?.destroy();
  },
};
</script>
