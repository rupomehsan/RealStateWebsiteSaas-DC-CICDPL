<template>
  <div class="card wcm-card mb-3" :class="{ open }">
    <div class="card-header d-flex justify-content-between align-items-center wcm-card-head" @click="open = !open">
      <h6 class="mb-0">অর্ডার গাইড (Order Guide)</h6>
      <div class="wcm-head-actions">
        <label class="wcm-switch" @click.stop>
          <input
            type="checkbox"
            :checked="contentSettingsStore.isActive('order_guide')"
            @change="contentSettingsStore.setActive('order_guide', $event.target.checked)"
          />
          <span class="wcm-switch-slider"></span>
        </label>
        <span class="wcm-chevron"><i class="zmdi zmdi-chevron-down"></i></span>
      </div>
    </div>

    <div class="card-body" v-show="open">
      <div v-if="loading" class="text-muted" style="font-size: 13px">লোড হচ্ছে...</div>

      <template v-else>
        <div class="row">
          <div class="col-md-6 wcm-field">
            <label>টাইটেল</label>
            <input type="text" class="form-control" v-model="title" />
          </div>
          <div class="col-md-6 wcm-field">
            <label>সাব-টাইটেল</label>
            <input type="text" class="form-control" v-model="content.subtitle" />
          </div>
        </div>

        <!-- WhatsApp guide -->
        <div class="wcm-list">
          <label class="wcm-list-label">WhatsApp গাইড</label>
          <div class="row">
            <div class="col-md-6 wcm-field">
              <label>হেডিং</label>
              <input type="text" class="form-control" v-model="content.whatsapp_heading" />
            </div>
            <div class="col-md-6 wcm-field">
              <label>বাটন টেক্সট</label>
              <input type="text" class="form-control" v-model="content.whatsapp_cta" />
            </div>
          </div>
          <div v-for="(step, idx) in content.whatsapp_steps" :key="idx" class="wcm-list-row">
            <input type="text" class="form-control" v-model="content.whatsapp_steps[idx]" />
            <button type="button" class="btn btn-outline-danger btn-sm wcm-remove-btn" @click="content.whatsapp_steps.splice(idx, 1)">
              <i class="zmdi zmdi-close"></i>
            </button>
          </div>
          <button type="button" class="btn btn-outline-secondary btn-sm" @click="content.whatsapp_steps.push('')">
            <i class="zmdi zmdi-plus"></i> স্টেপ যোগ করুন
          </button>
        </div>

        <!-- Messenger guide -->
        <div class="wcm-list">
          <label class="wcm-list-label">Messenger গাইড</label>
          <div class="row">
            <div class="col-md-6 wcm-field">
              <label>হেডিং</label>
              <input type="text" class="form-control" v-model="content.messenger_heading" />
            </div>
            <div class="col-md-6 wcm-field">
              <label>বাটন টেক্সট</label>
              <input type="text" class="form-control" v-model="content.messenger_cta" />
            </div>
          </div>
          <div v-for="(step, idx) in content.messenger_steps" :key="idx" class="wcm-list-row">
            <input type="text" class="form-control" v-model="content.messenger_steps[idx]" />
            <button type="button" class="btn btn-outline-danger btn-sm wcm-remove-btn" @click="content.messenger_steps.splice(idx, 1)">
              <i class="zmdi zmdi-close"></i>
            </button>
          </div>
          <button type="button" class="btn btn-outline-secondary btn-sm" @click="content.messenger_steps.push('')">
            <i class="zmdi zmdi-plus"></i> স্টেপ যোগ করুন
          </button>
        </div>

        <div class="wcm-footer">
          <button type="button" class="btn btn-light btn-square px-4" :disabled="saving" @click="save">
            <i class="icon-lock"></i> {{ saving ? "সংরক্ষণ হচ্ছে..." : "সংরক্ষণ করুন" }}
          </button>
        </div>
      </template>
    </div>
  </div>
</template>

<script>
import axios from "axios";
import contentSettingsStore from "./contentSettingsStore";

function defaultContent() {
  return {
    subtitle: "Two easy ways to order, choose the one you like",
    whatsapp_heading: "Order on WhatsApp",
    whatsapp_cta: "Contact us on WhatsApp",
    whatsapp_steps: [
      "🛒 Add the items you like from the menu to the cart",
      "📝 Fill in your name, mobile number and address",
      "🚚 Select the delivery area",
      "💚 Tap the \"Order on WhatsApp\" button",
      "✅ WhatsApp opens with your order ready, just press Send",
    ],
    messenger_heading: "Order on Messenger",
    messenger_cta: "Contact us on Messenger",
    messenger_steps: [
      "🛒 Add the items you like from the menu to the cart",
      "📝 Fill in your name, mobile number and address",
      "🚚 Select the delivery area",
      "💙 Tap the button below or the Messenger icon in the navigation",
      "📋 Your order is copied. Messenger opens, paste it and press Send",
    ],
  };
}

function extractList(payload) {
  if (Array.isArray(payload)) return payload;
  if (payload && Array.isArray(payload.data)) return payload.data;
  if (payload && payload.data && Array.isArray(payload.data.data)) return payload.data.data;
  return [];
}

function parseContent(raw) {
  if (raw && typeof raw === "object" && !Array.isArray(raw)) return raw;
  if (typeof raw === "string" && raw) {
    try {
      const parsed = JSON.parse(raw);
      if (parsed && typeof parsed === "object" && !Array.isArray(parsed)) return parsed;
    } catch {
      /* ignore */
    }
  }
  return null;
}

export default {
  data: () => ({
    open: false,
    loading: true,
    saving: false,
    slug: null,
    title: "📦 How to order",
    content: defaultContent(),
    contentSettingsStore,
  }),
  created() {
    this.fetchData();
    contentSettingsStore.ensureLoaded();
  },
  methods: {
    async fetchData() {
      this.loading = true;
      try {
        const res = await axios.get("order-guides", {
          params: { status: "active", get_all: 1, limit: 1 },
        });
        const record = extractList(res.data)[0];
        if (record) {
          this.slug = record.slug;
          this.title = record.title || this.title;
          const parsed = parseContent(record.content);
          if (parsed) this.content = { ...defaultContent(), ...parsed };
        }
      } catch (e) {
        console.error("Failed to load order guide data:", e);
      } finally {
        this.loading = false;
      }
    },

    async save() {
      this.saving = true;
      try {
        const payload = {
          title: this.title,
          content: JSON.stringify(this.content),
        };

        const res = this.slug
          ? await axios.post(`order-guides/update/${this.slug}`, payload)
          : await axios.post("order-guides/store", payload);

        const saved = res.data?.data;
        if (saved?.slug) this.slug = saved.slug;

        if (typeof window.s_alert === "function") {
          window.s_alert("Data successfully saved");
        } else {
          alert("সংরক্ষণ হয়েছে");
        }
      } catch (e) {
        console.error("Failed to save order guide data:", e);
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
