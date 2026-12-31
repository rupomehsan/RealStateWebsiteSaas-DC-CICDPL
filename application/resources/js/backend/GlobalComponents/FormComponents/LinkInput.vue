<template>
  <div>
    <select-input :name="`${name}_choice`" :value="choice" :data_list="options" placeholder="Search a page, category or product…" @change="pick" />
    <input
      v-if="choice === OTHER"
      v-model="typed"
      type="text"
      class="form-control form-control-square mt-2"
      maxlength="250"
      aria-label="Link"
      placeholder="https://example.com or /shop"
      @blur="tidy"
    />
    <input type="hidden" :name="name" :value="link" />
  </div>
</template>

<script>
import axios from "axios";
import SelectInput from "./SelectInput.vue";

const OTHER = "__other";

/** Where a button of the Professional shop leads: a page, category or product of the shop, or any other address. */
export default {
  components: { SelectInput },
  props: { name: { type: String, required: true }, value: { type: String, default: "" } },

  data: () => ({
    OTHER,
    link: "",
    typed: "",
    choice: "",
    options: [
      { label: "Other link…", value: OTHER },
      { label: "Home page", value: "/" },
      { label: "All products", value: "/shop" },
      { label: "New products", value: "/shop?sort=new" },
      { label: "Cheapest first", value: "/shop?sort=price-low" },
      { label: "Blog", value: "/blog" },
      { label: "FAQ", value: "/page/faq" },
      { label: "About us", value: "/page/about" },
      { label: "Outlets", value: "/page/outlets" },
      { label: "Video gallery", value: "/page/videos" },
      { label: "Track order", value: "/track" },
    ],
  }),

  watch: {
    value: { immediate: true, handler(value) { this.show(value); } },
    typed(value) { if (this.choice === OTHER) this.link = value.trim(); },
  },

  async created() {
    const targets = await axios.get("hero-sections/link-targets").then((r) => r.data.data).catch(() => []);
    this.options = [...this.options, ...targets];
    this.show(this.link);
  },

  methods: {
    /** A saved address that is in the list is shown by its name, anything else as "Other link" */
    show(value) {
      this.link = value || "";
      const known = this.options.some((option) => option.value === this.link);
      this.choice = !this.link ? "" : known ? this.link : OTHER;
      this.typed = known ? "" : this.link;
    },
    pick(value) {
      this.choice = value;
      this.link = value === OTHER ? this.typed.trim() : value;
    },
    /** facebook.com/shop typed without https:// is another website, not a page of the shop */
    tidy() {
      if (/^[\w-]+(\.[\w-]+)*\.[a-z]{2,}([/?#]|$)/i.test(this.typed.trim())) this.typed = `https://${this.typed.trim()}`;
    },
  },
};
</script>
