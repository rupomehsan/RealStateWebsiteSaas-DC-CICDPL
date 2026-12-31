<template>
  <form class="crud-form" @submit.prevent="submit">
    <page-header :title="title" :subtitle="subtitle">
      <template #actions>
        <a v-if="slug && view" class="btn btn-light btn-sm" :href="view" target="_blank" rel="noopener"><i class="fa-regular fa-eye" aria-hidden="true"></i> See it on the website</a>
      </template>
    </page-header>

    <div class="card">
      <div class="card-body">
        <div v-if="loading" class="text-center py-5"><div class="spinner-border spinner-border-sm" role="status"></div></div>
        <!-- keyed: after saving, the boxes show what is stored now -->
        <div v-else :key="round" class="row">
          <common-input v-for="field in $form_order(fields)" :key="field.name" v-bind="field" :value="row[field.name] ?? ''" />
        </div>
      </div>
      <div class="card-footer form-actions">
        <button type="submit" class="btn btn-primary" :disabled="saving || loading">
          <span v-if="saving" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
          <i v-else class="fa-solid fa-check" aria-hidden="true"></i> Save
        </button>
      </div>
    </div>
  </form>
</template>

<script>
import axios from "axios";

/** A module of which a shop has just one (About us, Terms and policy): no list, one form that makes the row or changes it. */
export default {
  props: {
    api: { type: String, required: true },
    fields: { type: Array, required: true },
    title: { type: String, required: true },
    subtitle: { type: String, default: "" },
    view: { type: String, default: "" },
  },
  data: () => ({ row: {}, slug: null, loading: true, saving: false, round: 0 }),
  created() {
    this.load();
  },
  methods: {
    async load() {
      try {
        // the newest active row is the one the website shows
        const answer = await axios.get(`${this.api}?get_all=1&limit=1&status=active&sort_by_col=id&sort_type=desc`);
        this.row = answer.data?.data?.[0] ?? {};
        this.slug = this.row.slug ?? null;
        this.round++;
        this.loading = false;
      } catch {
        window.s_alert("Could not load the page", "error");
      }
    },
    async submit(event) {
      if (this.saving) return;
      this.saving = true;
      try {
        const data = new FormData(event.target);
        this.fields.filter((field) => field.type === "textarea").forEach((field) => data.set(field.name, $(`#${field.name}`).summernote("code")));
        await axios.post(this.slug ? `${this.api}/update/${this.slug}` : `${this.api}/store`, data);
        window.s_alert("Saved");
        await this.load();
      } finally {
        this.saving = false;
      }
    },
  },
};
</script>
