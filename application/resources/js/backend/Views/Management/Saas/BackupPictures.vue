<template>
  <div class="iv">
    <page-header title="Images backup" subtitle="Download the pictures of your website, all together or by kind." />
    <list-card>
        <thead><tr><th>Pictures</th><th class="num">Files</th><th class="num">Size</th><th></th></tr></thead>
        <tbody>
          <tr v-for="row in rows" :key="row.key" :class="{ 'bk-on': row.key === $route.params.kind }">
            <td><b>{{ NAME[row.key] }}</b></td>
            <td class="num">{{ row.count }}</td>
            <td class="num">{{ size(row.bytes) }}</td>
            <td class="acts"><button type="button" class="btn btn-sm" :class="row.key === $route.params.kind ? 'btn-primary' : 'btn-light'" :disabled="!row.count || Boolean(busy)" @click="get(row.key)">{{ busy === row.key ? "Preparing…" : "Download" }}</button></td>
          </tr>
          <tr v-if="!rows.length"><td colspan="4" class="none">Loading…</td></tr>
        </tbody>
      </list-card>
  </div>
</template>

<script setup>
import axios from "axios";
import { ref } from "vue";
import { download, size } from "./download.js";
import "../InventoryManagement/Stock/inventory.css";

const NAME = {
  all: "All images", products: "Product images", categories: "Category images", brands: "Brand and label images", banners: "Banner and slider images",
  blog: "Blog images", users: "User images", tickets: "Support request files", other: "Other images",
};
const rows = ref([]);
axios.get("saas/backup", { noCache: true }).then(({ data }) => (rows.value = data.data.pictures));

const busy = ref("");
async function get(kind) {
  busy.value = kind;
  await download(`saas/export/pictures/${kind}`, `images-${kind}.zip`);
  busy.value = "";
}
</script>

<style scoped>
.bk-on td { background: rgb(var(--primary-rgb) / 0.07); }
</style>
