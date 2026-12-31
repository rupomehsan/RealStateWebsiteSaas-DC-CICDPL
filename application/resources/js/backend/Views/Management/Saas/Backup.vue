<template>
  <div>
    <page-header title="Database backup" subtitle="Keep a copy of your website on your own computer." />
    <p v-if="last !== undefined" class="mb-3"><i class="fa-regular fa-clock me-2" aria-hidden="true"></i><span>Last full backup:</span> <b>{{ last ? clock(last) : "Never" }}</b></p>
    <div class="row">
      <div v-for="file in FILES" :key="file.path" class="col-md-6 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <h2 class="h6"><i :class="file.icon" class="me-2" aria-hidden="true"></i><span>{{ file.title }}</span></h2>
            <p class="text-muted">{{ file.text }}</p>
            <button type="button" class="btn btn-primary" :disabled="Boolean(busy)" @click="get(file)">{{ busy === file.path ? "Preparing…" : file.button }}</button>
          </div>
        </div>
      </div>
    </div>
    <p class="text-muted">The files hold your customers' names and phone numbers. Keep them in a safe place and do not share them.</p>
    <p class="text-muted">Pictures are not in these files: download them under Images backup.</p>
  </div>
</template>

<script setup>
import axios from "axios";
import { ref } from "vue";
import { clock } from "../Pos/receipt.js";
import { download } from "./download.js";

const FILES = [
  { path: "saas/export", icon: "fa-solid fa-database", title: "Full backup", text: "Everything in the website in one file: products, orders, customers, stock, accounts and settings.", button: "Download full backup", end: "backup.json" },
  { path: "saas/export/lists", icon: "fa-solid fa-table", title: "Lists for Excel", text: "Products, stock by size, orders, sold products, customers and purchases. Every list opens in Excel.", button: "Download lists", end: "lists.zip" },
];
const last = ref();
const load = async () => (last.value = (await axios.get("saas/backup", { noCache: true })).data.data.last_backup_at);
load();

const busy = ref("");
async function get(file) {
  busy.value = file.path;
  if ((await download(file.path, file.end)) && file.path === "saas/export") load();
  busy.value = "";
}
</script>
