<template>
  <form class="crud-form" @submit.prevent="submit">
    <page-header :title="slug ? 'Edit user' : 'Create user'" subtitle="Someone who may sign in to this admin panel.">
      <template #actions>
        <router-link class="btn btn-light btn-sm" :to="{ name: 'AllUser' }">
          <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to list
        </router-link>
      </template>
    </page-header>

    <div class="card us-card">
      <div class="card-body">
        <div class="form-group">
          <label for="us-name">Full name</label>
          <input id="us-name" v-model.trim="form.name" name="name" type="text" class="form-control" maxlength="30" required />
        </div>
        <div class="form-group">
          <label for="us-email">Email (used to sign in)</label>
          <input id="us-email" v-model.trim="form.email" name="email" type="email" class="form-control" maxlength="50" autocomplete="off" required />
        </div>
        <div class="form-group">
          <label for="us-pass">Password</label>
          <input id="us-pass" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password" :required="!slug" />
          <small v-if="slug">Leave empty to keep the current password.</small>
        </div>
        <div class="form-group mb-0">
          <label for="us-role">Role</label>
          <select id="us-role" v-model="form.role_id" name="role_id" class="form-control" required>
            <option value="" disabled>Choose a role</option>
            <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.name }}</option>
          </select>
          <small v-if="loaded && !roles.length">
            There is no role yet. <router-link :to="{ name: 'CreateRole' }">Create a role first</router-link>
          </small>
        </div>
      </div>
      <div class="card-footer form-actions">
        <router-link class="btn btn-light" :to="{ name: 'AllUser' }">Cancel</router-link>
        <button type="submit" class="btn btn-primary" :disabled="saving">
          <span v-if="saving" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
          <i v-else class="fa-solid fa-check" aria-hidden="true"></i> Save user
        </button>
      </div>
    </div>
  </form>
</template>

<script>
import axios from "axios";
import { mapActions, mapState } from "pinia";
import { store } from "../store";

export default {
  data: () => ({ slug: null, form: { name: "", email: "", role_id: "" }, roles: [], loaded: false, saving: false }),
  computed: { ...mapState(store, ["item"]) },
  async created() {
    this.slug = this.$route.params.id ?? null;
    axios.get("roles", { params: { limit: 100 } }).then(({ data }) => {
      this.roles = data?.data?.data ?? [];
      this.loaded = true;
    });
    if (!this.slug) return;
    await this.details(this.slug);
    this.form = { name: this.item?.name ?? "", email: this.item?.email ?? "", role_id: this.item?.role_id ?? "" };
  },
  methods: {
    ...mapActions(store, ["create", "update", "details", "set_only_latest_data"]),
    async submit(event) {
      if (this.saving) return;
      this.saving = true;
      this.set_only_latest_data(true);
      try {
        const answer = this.slug ? await this.update(event) : await this.create(event);
        if ([200, 201].includes(answer?.status)) {
          window.s_alert("User saved");
          this.$router.push({ name: "AllUser" });
        }
      } finally {
        this.saving = false;
      }
    },
  },
};
</script>

<style scoped>
.us-card { max-width: 640px; }
.form-group { margin-bottom: 18px; }
.form-group small { display: block; margin-top: 5px; color: var(--text-light); }
</style>
