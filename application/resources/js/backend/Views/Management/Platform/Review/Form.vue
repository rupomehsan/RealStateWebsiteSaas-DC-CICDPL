<template>
  <form class="crud-form" @submit.prevent="submit">
    <page-header :title="id ? 'Edit review' : 'New review'" subtitle="Add only what a customer really said, with their permission.">
      <template #actions>
        <router-link class="btn btn-light btn-sm" :to="{ name: 'AllPlatformReview' }"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to list</router-link>
      </template>
    </page-header>

    <div v-if="!form" class="card"><div class="card-body"><span class="skeleton"></span></div></div>
    <div v-else class="card">
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label" for="r-name">Customer name</label><input id="r-name" v-model.trim="form.name" class="form-control" required maxlength="80" /><field-error :errors="errors.name" /></div>
          <div class="col-md-4"><label class="form-label" for="r-business">Business</label><input id="r-business" v-model.trim="form.business" class="form-control" maxlength="120" /><field-error :errors="errors.business" /></div>
          <div class="col-md-4"><label class="form-label" for="r-website">Website</label><input id="r-website" v-model.trim="form.website" type="url" class="form-control" maxlength="200" placeholder="https://" /><field-error :errors="errors.website" /></div>
          <div class="col-md-4">
            <label class="form-label" for="r-plan">Package</label>
            <select id="r-plan" v-model="form.plan_id" class="form-select"><option :value="null">All packages</option><option v-for="p in plans" :key="p.id" :value="p.id">{{ p.name }}</option></select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="r-rating">Rating</label>
            <select id="r-rating" v-model.number="form.rating" class="form-select"><option v-for="n in [5, 4, 3, 2, 1]" :key="n" :value="n">{{ n }} / 5</option></select>
          </div>
          <div class="col-md-4"><label class="form-label" for="r-sort">Order on the page</label><input id="r-sort" v-model="form.sort_order" type="number" min="0" class="form-control" /></div>
          <div class="col-12"><both-languages id="r-text" v-model="form.text" label="Review" :rows="4" :maxlength="1000" /><field-error :errors="errors['text.bn'] || errors['text.en']" /></div>
          <div class="col-12"><div class="form-check"><input id="r-published" v-model="form.is_published" type="checkbox" class="form-check-input" /><label class="form-check-label" for="r-published">Show on the website</label></div></div>
        </div>
      </div>
      <div class="card-footer form-actions">
        <router-link class="btn btn-light" :to="{ name: 'AllPlatformReview' }">Cancel</router-link>
        <button type="submit" class="btn btn-primary" :disabled="saving"><i class="fa-solid fa-check" aria-hidden="true"></i> Save changes</button>
      </div>
    </div>
  </form>
</template>

<script>
import api, { errorMessage } from "../api.js";
import BothLanguages from "../components/BothLanguages.vue";
import FieldError from "../components/FieldError.vue";

export default {
  components: { BothLanguages, FieldError },
  props: { id: { type: String, default: null } },
  data: () => ({ form: null, plans: [], errors: {}, saving: false }),
  async created() {
    this.plans = (await api.get("plans")).data.data;
    const r = this.id ? (await api.get(`reviews/${this.id}`)).data.data : {};
    this.form = {
      name: r.name || "", business: r.business || "", website: r.website || "", plan_id: r.plan_id ?? null, rating: r.rating || 5,
      sort_order: r.sort_order || 0, is_published: r.is_published ?? true, text: r.text || { bn: "", en: "" },
    };
  },
  methods: {
    async submit() {
      this.saving = true;
      this.errors = {};
      try {
        await (this.id ? api.put(`reviews/${this.id}`, this.form) : api.post("reviews", this.form));
        window.s_alert("Saved");
        this.$router.push({ name: "AllPlatformReview" });
      } catch (e) {
        this.errors = e.response?.data?.errors || {};
        window.s_alert(errorMessage(e), "error");
      } finally {
        this.saving = false;
      }
    },
  },
};
</script>
