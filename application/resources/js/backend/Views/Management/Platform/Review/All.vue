<template>
  <list-page
    ref="list"
    title="Customer reviews"
    subtitle="What shop owners say about you. Shown on the package pages."
    endpoint="reviews"
    :columns="columns"
    :tabs="tabs"
    search-placeholder="Search name or business…"
  >
    <template #actions>
      <router-link :to="{ name: 'CreatePlatformReview' }" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus" aria-hidden="true"></i> New review</router-link>
    </template>
    <template #name="{ row }"><router-link class="cell-strong" :to="{ name: 'EditPlatformReview', params: { id: row.id } }">{{ row.name }}</router-link><small class="d-block text-muted">{{ row.business }}</small></template>
    <template #text="{ row }"><span class="pf-clip" translate="no">{{ row.text?.bn || row.text?.en }}</span></template>
    <template #rating="{ row }">{{ row.rating }} / 5</template>
    <template #plan="{ row }">{{ row.plan?.name || "All packages" }}</template>
    <template #status="{ row }"><status-badge :status="row.is_published ? 'active' : 'inactive'" /></template>
    <template #menu="{ row }">
      <router-link class="dropdown-item" :to="{ name: 'EditPlatformReview', params: { id: row.id } }"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Edit</router-link>
      <button type="button" class="dropdown-item is-danger" @click="remove(row)"><i class="fa-solid fa-trash" aria-hidden="true"></i> Delete</button>
    </template>
  </list-page>
</template>

<script>
import api, { errorMessage } from "../api.js";
import ListPage from "../components/ListPage.vue";
import StatusBadge from "../components/StatusBadge.vue";

export default {
  components: { ListPage, StatusBadge },
  data: () => ({
    columns: [
      { key: "name", label: "Customer" },
      { key: "text", label: "Review", csv: (row) => row.text?.bn || row.text?.en },
      { key: "rating", label: "Rating" },
      { key: "plan", label: "Package", csv: (row) => row.plan?.name || "All packages" },
      { key: "status", label: "Status", csv: (row) => (row.is_published ? "Published" : "Hidden") },
    ],
    tabs: [
      { value: "", label: "All", icon: "fa-solid fa-list" },
      { value: "published", label: "Published", icon: "fa-regular fa-circle-check" },
      { value: "hidden", label: "Hidden", icon: "fa-regular fa-eye-slash" },
    ],
  }),
  methods: {
    async remove(row) {
      if (!(await window.s_confirm(`Delete the review of “${row.name}”?`))) return;
      try {
        await api.delete(`reviews/${row.id}`);
        window.s_alert("Deleted");
        this.$refs.list.load();
      } catch (e) {
        window.s_alert(errorMessage(e), "error");
      }
    },
  },
};
</script>
