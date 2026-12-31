<template>
  <form class="crud-form" @submit.prevent="submit">
    <page-header :title="slug ? 'Edit review' : 'New review'" subtitle="Shown in the review slider of your website.">
      <template #actions>
        <router-link class="btn btn-light btn-sm" :to="{ name: 'AllTestimonial' }">
          <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to list
        </router-link>
      </template>
    </page-header>

    <div class="card rf-card">
      <div class="card-body">
        <input type="hidden" name="is_published" value="1" />

        <div class="form-group">
          <label for="rf-name">Name</label>
          <input id="rf-name" v-model.trim="name" name="customer_name" type="text" class="form-control" maxlength="255" required />
        </div>

        <fieldset class="form-group">
          <legend>Rating</legend>
          <div class="rf-stars">
            <label v-for="n in 5" :key="n" :class="{ on: n <= rating }" :title="`${n}/5`">
              <input v-model.number="rating" type="radio" name="rating" :value="n" :aria-label="`${n}/5`" />
              <i class="fa-solid fa-star" aria-hidden="true"></i>
            </label>
            <span>{{ rating }}/5</span>
          </div>
        </fieldset>

        <div class="form-group">
          <label for="rf-image">Picture <small>(optional)</small></label>
          <div class="rf-picture">
            <img v-if="preview" :src="preview" alt="" />
            <span v-else class="rf-letter" aria-hidden="true">{{ (name || "★").charAt(0) }}</span>
            <input id="rf-image" ref="file" name="customer_image" type="file" accept="image/*" class="form-control" @change="pick" />
            <button v-if="preview" type="button" class="btn btn-light btn-sm" @click="removePicture">Remove</button>
          </div>
          <input v-if="removed" type="hidden" name="customer_image" value="" />
        </div>

        <div class="form-group mb-0">
          <label for="rf-text">Comment</label>
          <textarea id="rf-text" v-model="text" name="testimonial_text" class="form-control" rows="4" maxlength="1000" required></textarea>
        </div>
      </div>
      <div class="card-footer form-actions">
        <router-link class="btn btn-light" :to="{ name: 'AllTestimonial' }">Cancel</router-link>
        <button type="submit" class="btn btn-primary" :disabled="saving">
          <span v-if="saving" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
          <i v-else class="fa-solid fa-check" aria-hidden="true"></i> Save review
        </button>
      </div>
    </div>
  </form>
</template>

<script>
import { mapActions, mapState } from "pinia";
import { store } from "../store";

/** Basic and Medium: name, picture, stars and comment, nothing else. */
export default {
  data: () => ({ slug: null, name: "", text: "", rating: 5, preview: "", removed: false, hadPicture: false, saving: false }),
  computed: { ...mapState(store, ["item"]) },
  async created() {
    this.slug = this.$route.params.id ?? null;
    if (!this.slug) return;
    await this.details(this.slug);
    this.name = this.item?.customer_name ?? "";
    this.rating = Number(this.item?.rating) || 5;
    // older ones were written in the rich editor
    this.text = new DOMParser().parseFromString(this.item?.testimonial_text ?? "", "text/html").body.textContent.trim();
    const picture = this.item?.customer_image;
    if (picture && picture !== "default.png") {
      this.preview = /^(https?:|\/)/.test(picture) ? picture : `/${picture}`;
      this.hadPicture = true;
    }
  },
  methods: {
    ...mapActions(store, ["create", "update", "details", "set_only_latest_data"]),
    pick(e) {
      const file = e.target.files[0];
      if (!file) return;
      this.preview = URL.createObjectURL(file);
      this.removed = false;
    },
    removePicture() {
      this.$refs.file.value = "";
      this.preview = "";
      this.removed = this.hadPicture;
    },
    async submit(event) {
      if (this.saving) return;
      this.saving = true;
      this.set_only_latest_data(true);
      try {
        const answer = this.slug ? await this.update(event) : await this.create(event);
        if ([200, 201].includes(answer?.status)) {
          window.s_alert("Review saved");
          this.$router.push({ name: "AllTestimonial" });
        }
      } finally {
        this.saving = false;
      }
    },
  },
};
</script>

<style scoped>
.rf-card { max-width: 640px; }
.form-group { margin-bottom: 18px; }
.form-group legend { font-size: inherit; margin-bottom: 6px; float: none; }
.rf-picture { display: flex; align-items: center; gap: 12px; }
.rf-picture img, .rf-letter { flex: none; width: 52px; height: 52px; border-radius: 50%; object-fit: cover; }
.rf-letter { display: grid; place-items: center; background: #e63946; color: #fff; font-size: 1.3rem; font-weight: 700; }
.rf-picture .btn { flex: none; }
.rf-stars { display: flex; align-items: center; gap: 2px; }
.rf-stars label { position: relative; margin: 0; padding: 4px; cursor: pointer; font-size: 1.6rem; line-height: 1; color: var(--border-color); }
.rf-stars label.on { color: #f59e0b; }
.rf-stars input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
.rf-stars label:focus-within { outline: 2px solid currentColor; border-radius: 6px; }
.rf-stars span { margin-left: 8px; color: var(--text-light); }
</style>
