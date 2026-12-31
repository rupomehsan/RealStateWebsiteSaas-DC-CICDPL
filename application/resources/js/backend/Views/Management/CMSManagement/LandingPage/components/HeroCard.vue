<template>
  <div class="card wcm-card mb-3" :class="{ open }">
    <div class="card-header d-flex justify-content-between align-items-center wcm-card-head" @click="open = !open">
      <h6 class="mb-0">হিরো সেকশন (Hero)</h6>
      <div class="wcm-head-actions">
        <label class="wcm-switch" @click.stop>
          <input
            type="checkbox"
            :checked="contentSettingsStore.isActive('hero')"
            @change="contentSettingsStore.setActive('hero', $event.target.checked)"
          />
          <span class="wcm-switch-slider"></span>
        </label>
        <span class="wcm-chevron"><i class="zmdi zmdi-chevron-down"></i></span>
      </div>
    </div>

    <div class="card-body" v-show="open">
      <div v-if="loading" class="text-muted" style="font-size: 13px">লোড হচ্ছে...</div>

      <div class="row" v-else>
         <div class="col-md-6 wcm-field">
          <label>টাইপ</label>
          <select class="form-control" v-model="data.type">
            <option value="image">ইমেজ</option>
            <option value="video">ভিডিও</option>
          </select>
        </div>
        <div class="col-md-6 wcm-field" v-if="data.type === 'video'">
          <label>ভিডিও লিংক (YouTube বা .mp4)</label>
          <input type="text" class="form-control" placeholder="https://www.youtube.com/watch?v=..." v-model.trim="data.video_url" />
          <small class="text-muted">পেজের শুরুতে বড় ফ্রেমে পুরো ভিডিওটা চলবে। শব্দ বন্ধ অবস্থায় শুরু হয়, ক্রেতা চাইলে চালু করতে পারে।</small>
          <small v-if="data.video_url && !videoLinkOk" class="text-danger d-block">এই লিংক চলবে না। YouTube লিংক, অথবা .mp4 দিয়ে শেষ হওয়া লিংক দিন।</small>
        </div>
        <template v-if="data.type">
          <div class="col-md-6 wcm-field">
            <label>{{ data.type === 'video' ? 'ভিডিও লোড হওয়ার আগের ছবি' : 'ব্যাকগ্রাউন্ড ইমেজ' }}</label>
            <input type="file" class="form-control" accept="image/*" @change="onImageChange" />
            <img v-if="imagePreview" :src="imagePreview" alt="" class="wcm-img-preview" />
          </div>
          <div class="col-md-6 wcm-field">
            <label>হেডিং</label>
            <input type="text" class="form-control" placeholder="যেমন: সেরা মানের প্রোডাক্ট" v-model="data.heading" />
          </div>
          <div class="col-md-6 wcm-field">
            <label>সাব-হেডিং</label>
            <input type="text" class="form-control" v-model="data.subheading" />
          </div>
          <div class="col-md-12 wcm-field">
            <label>বর্ণনা</label>
            <textarea class="form-control" rows="2" v-model="data.description"></textarea>
          </div>
        
          
        </template>

       
      </div>

      <div class="wcm-footer">
        <button type="button" class="btn btn-light btn-square px-4" :disabled="saving" @click="save">
          <i class="icon-lock"></i> {{ saving ? "সংরক্ষণ হচ্ছে..." : "সংরক্ষণ করুন" }}
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import axios from "axios";
import contentSettingsStore from "./contentSettingsStore";

function defaults() {
  return {
    is_active: true,
    heading: "",
    subheading: "",
    description: "",
    button_text: "Order now",
    button_link: "#orderForm",
    type: "image",
    video_url: "",
    background_image: "",
    image_alt_text: "",
    text_color: "",
    background_color: "",
    display_order: 1,
  };
}

// GET /api/v1/hero-sections can respond as a plain array, {data:[...]},
// or a paginated {data:{data:[...]}} shape depending on query params.
function extractList(payload) {
  if (Array.isArray(payload)) return payload;
  if (payload && Array.isArray(payload.data)) return payload.data;
  if (payload && payload.data && Array.isArray(payload.data.data)) return payload.data.data;
  return [];
}

function resolveUrl(path) {
  if (!path) return "";
  if (/^https?:\/\//i.test(path)) return path;
  return `${window.location.origin}/${String(path).replace(/^\/+/, "")}`;
}

export default {
  data: () => ({
    open: false,
    loading: true,
    saving: false,
    slug: null,
    data: defaults(),
    imageFile: null,
    imageFilePreview: "",
    contentSettingsStore,
  }),
  computed: {
    videoLinkOk() {
      const url = this.data.video_url || "";
      return /(youtube\.com\/(watch\?(.*&)?v=|embed\/|live\/|shorts\/)|youtu\.be\/)[A-Za-z0-9_-]{11}/.test(url) || /\.(mp4|webm|mov|m4v)(\?.*)?$/i.test(url);
    },
    imagePreview() {
      return this.imageFilePreview || resolveUrl(this.data.background_image);
    },
  },
  created() {
    this.fetchHero();
    contentSettingsStore.ensureLoaded();
  },
  methods: {
    onImageChange(e) {
      const file = e.target.files && e.target.files[0];
      if (!file) return;
      this.imageFile = file;
      this.imageFilePreview = URL.createObjectURL(file);
    },
    async fetchHero() {
      this.loading = true;
      try {
        const res = await axios.get("hero-sections", {
          params: { status: "active", get_all: 1, limit: 1 },
        });
        const list = extractList(res.data);
        const record = list[0];
        if (record) {
          this.slug = record.slug;
          this.data = {
            ...defaults(),
            ...record,
            is_active: record.is_active === "yes" || record.is_active === true,
          };
        }
      } catch (e) {
        console.error("Failed to load hero section:", e);
      } finally {
        this.loading = false;
      }
    },

    async save() {
      this.saving = true;
      try {
        let body;

        if (this.imageFile) {
          body = new FormData();
          Object.entries(this.data).forEach(([key, val]) => {
            if (key === "background_image" || val === null || val === undefined) return;
            body.append(key, key === "is_active" ? (val ? "yes" : "no") : val);
          });
          body.append("background_image", this.imageFile);
        } else {
          body = {
            ...this.data,
            is_active: this.data.is_active ? "yes" : "no",
          };
        }

        const res = this.slug
          ? await axios.post(`hero-sections/update/${this.slug}`, body)
          : await axios.post("hero-sections/store", body);

        const saved = res.data?.data;
        if (saved?.slug) this.slug = saved.slug;
        if (saved?.background_image) this.data.background_image = saved.background_image;
        this.imageFile = null;
        this.imageFilePreview = "";

        if (typeof window.s_alert === "function") {
          window.s_alert("Data successfully saved");
        } else {
          alert("সংরক্ষণ হয়েছে");
        }
      } catch (e) {
        console.error("Failed to save hero section:", e);
        const msg = e?.response?.data?.message || "সংরক্ষণ ব্যর্থ হয়েছে";
        if (typeof window.s_alert === "function") {
          window.s_alert(msg, "error");
        } else {
          alert(msg);
        }
      } finally {
        this.saving = false;
      }
    },
  },
};
</script>
