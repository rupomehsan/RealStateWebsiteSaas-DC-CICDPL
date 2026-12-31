<template>
  <list-page
    ref="list"
    title="Invoices & payments"
    subtitle="Check bKash/Nagad payments against your statement, then confirm them."
    endpoint="invoices"
    :columns="columns"
    :tabs="tabs"
    :bulk="bulk"
    :tab="$route.query.needs_review === '1' ? 'review' : ''"
    :params="params"
    search-placeholder="Search invoice, TrxID or shop…"
  >
    <template #invoice_number="{ row }"><b>{{ row.invoice_number }}</b></template>
    <template #tenant="{ row }"><router-link v-if="row.tenant && !row.tenant.deleted_at" :to="{ name: 'DetailsPlatformShop', params: { id: row.tenant.id } }">{{ row.tenant.name }}</router-link><template v-else>{{ row.tenant?.name || "—" }} <small v-if="row.tenant" class="text-muted">deleted</small></template></template>
    <template #plan="{ row }">{{ row.plan?.name }} <small class="text-muted">{{ row.kind === "upgrade" ? "upgrade" : row.billing_cycle }}</small></template>
    <template #amount="{ row }">{{ taka(row.amount) }}</template>
    <template #payment="{ row }">
      <template v-if="row.status === 'paid'">{{ row.gateway }} · {{ row.transaction_id || "—" }}</template>
      <template v-else-if="row.payment_submission"><b>{{ row.payment_submission.method }}</b> · {{ row.payment_submission.transaction_id }}<small class="d-block text-muted">{{ row.payment_submission.sender_number }}</small></template>
      <template v-else>—</template>
    </template>
    <template #status="{ row }"><status-badge :status="row.status" /><small v-if="row.status === 'void' && row.notes" class="d-block text-muted" style="max-width: 260px; white-space: normal; overflow-wrap: anywhere">{{ row.notes }}</small></template>
    <template #due_date="{ row }">{{ date(row.due_date) }}</template>

    <template #menu="{ row }">
      <template v-if="row.status === 'unpaid'">
        <button type="button" class="dropdown-item" @click="markPaid(row)"><i class="fa-solid fa-check" aria-hidden="true"></i> Confirm payment</button>
        <button type="button" class="dropdown-item is-danger" @click="voidInvoice(row)"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Void invoice</button>
      </template>
      <router-link v-else-if="row.tenant && !row.tenant.deleted_at" class="dropdown-item" :to="{ name: 'DetailsPlatformShop', params: { id: row.tenant.id } }"><i class="fa-regular fa-eye" aria-hidden="true"></i> Open website</router-link>
    </template>
  </list-page>
</template>

<script>
import Swal from "sweetalert2";
import api, { date, errorMessage, taka } from "../api.js";
import ListPage from "../components/ListPage.vue";
import StatusBadge from "../components/StatusBadge.vue";

export default {
  components: { ListPage, StatusBadge },
  data: () => ({
    columns: [
      { key: "invoice_number", label: "Invoice" },
      { key: "tenant", label: "Website" },
      { key: "plan", label: "Plan" },
      { key: "amount", label: "Amount" },
      { key: "payment", label: "Payment", csv: (row) => (row.status === "paid" ? [row.gateway, row.transaction_id] : [row.payment_submission?.method, row.payment_submission?.transaction_id]) },
      { key: "status", label: "Status" },
      { key: "due_date", label: "Due", class: "cell-muted", csv: (row) => date(row.due_date) },
    ],
    bulk: [
      { value: "mark-paid", label: "Confirm payment", question: "Check each TrxID against your statement first. Invoices without a TrxID are skipped." },
      { value: "void", label: "Void", question: "Paid invoices are skipped." },
    ],
    tabs: [
      { value: "", label: "All", icon: "fa-solid fa-list" },
      { value: "review", label: "To check", icon: "fa-solid fa-magnifying-glass-dollar" },
      { value: "unpaid", label: "Unpaid", icon: "fa-regular fa-clock" },
      { value: "paid", label: "Paid", icon: "fa-regular fa-circle-check" },
      { value: "void", label: "Void", icon: "fa-regular fa-circle-xmark" },
    ],
  }),
  methods: {
    date,
    taka,
    params: (tab) => (tab === "review" ? { needs_review: 1 } : { status: tab || undefined }),
    async ask(title, inputLabel, inputValue, confirmButtonText, inputValidator) {
      const answer = await Swal.fire({ title, input: "text", inputLabel, inputValue, showCancelButton: true, reverseButtons: true, confirmButtonText, inputAttributes: { maxlength: 255 }, inputValidator });
      return answer.isConfirmed ? answer.value || "" : null;
    },
    async send(invoice, action, body) {
      try {
        const { data } = await api.post(`invoices/${invoice.id}/${action}`, body);
        window.s_alert(data.message);
        this.$refs.list.load();
      } catch (e) {
        window.s_alert(errorMessage(e), "error");
      }
    },
    async markPaid(invoice) {
      const trx = await this.ask(`Confirm ${taka(invoice.amount)}`, "Transaction ID from your bKash/Nagad statement", invoice.payment_submission?.transaction_id || "", "Payment received");
      if (trx !== null) this.send(invoice, "mark-paid", { transaction_id: trx || undefined });
    },
    async voidInvoice(invoice) {
      const reason = await this.ask(`Void ${invoice.invoice_number}?`, "Reason (the website owner sees it on the Billing page)", "", "Void invoice",
        // a payment that was sent in is never refused without saying why
        (text) => (invoice.submitted_at && !text.trim() ? "Write why this payment is not accepted" : undefined));
      if (reason !== null) this.send(invoice, "void", { reason });
    },
  },
};
</script>
