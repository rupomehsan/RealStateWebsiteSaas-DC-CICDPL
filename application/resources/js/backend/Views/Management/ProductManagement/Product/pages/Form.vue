<template>
  <form class="crud-form" @submit.prevent="submitHandler">
    <page-header :title="pageTitle" :subtitle="pageSubtitle">
      <template #actions>
        <router-link
          v-if="param_id && item.slug"
          class="btn btn-light btn-sm"
          :to="{ name: `Details${setup.route_prefix}`, params: { id: item.slug } }"
        >
          <i class="fa-regular fa-eye" aria-hidden="true"></i> View
        </router-link>
        <router-link class="btn btn-light btn-sm" :to="{ name: `All${setup.route_prefix}` }">
          <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to list
        </router-link>
      </template>
    </page-header>

    <div class="card">
      <div class="card-header">
        <div>
          <h5 class="card-title">{{ singular }} information</h5>
          <p class="card-subtitle">All fields are saved together when you submit.</p>
        </div>
      </div>
      <div class="card-body pf">
        <!-- one part of the product at a time; the hidden ones stay in the form, so everything is saved together -->
        <div class="pf-tabs" role="tablist" aria-label="Parts of the product">
          <button
            v-for="t in tabs"
            :id="`pf-tab-${t.key}`"
            :key="t.key"
            type="button"
            role="tab"
            class="pf-tab"
            :class="{ on: tab === t.key }"
            :aria-selected="tab === t.key"
            :aria-controls="`pf-${t.key}`"
            @click="tab = t.key"
          >
            <i :class="t.icon" aria-hidden="true"></i> <span>{{ t.title }}</span>
          </button>
        </div>

        <div class="pf-panes">
          <section v-for="t in tabs" v-show="tab === t.key" :id="`pf-${t.key}`" :key="t.key" role="tabpanel" :aria-labelledby="`pf-tab-${t.key}`" :data-tab="t.key">
            <!-- the number that was here when the form was opened: sales made since then are not undone -->
            <input v-if="t.key === 'basic' && param_id && package_key === 'pro'" type="hidden" name="quantity_was" :value="item?.quantity ?? ''" />
            <div v-if="t.fields" class="row">
              <common-input
                v-for="form_field in t.fields"
                :key="form_field.name"
                :label="form_field.label"
                :type="form_field.type"
                :name="form_field.name"
                :placeholder="form_field.placeholder"
                :rows="form_field.rows"
                :multiple="form_field.multiple"
                :value="form_field.value"
                :sub_fields="form_field.sub_fields"
                :data_list="form_field.data_list"
                :is_visible="form_field.is_visible"
                :class="form_field.class"
              />
            </div>

            <!-- Lists the shop owner fills in once (Pro): open them in a new tab so this form is not lost -->
            <p v-if="t.fields?.some((f) => f.lookup)" class="text-muted small mt-1 mb-3">
              Missing one? Add a
              <template v-for="(item, i) in quick_links" :key="item.route">
                <a :href="href(item.route)" target="_blank" rel="noopener">{{ item.label }}</a><span v-if="i < quick_links.length - 1">, </span>
              </template>
              in a new tab, then
              <button type="button" class="btn btn-link btn-sm p-0 align-baseline" @click="refresh_lists">refresh the lists</button>.
            </p>

            <!-- Attribute options (size, colour …) -->
            <template v-if="t.key === 'attributes'">
              <!-- tells the API the options were on the form, so none chosen means "remove all" -->
              <input type="hidden" name="_has_attribute_options" value="1" />
              <input v-for="id in attribute_option_ids" :key="id" type="hidden" name="attribute_option_ids[]" :value="id" />
              <p class="text-muted small mb-3">
                Choose the sizes and colours this product comes in. Customers pick one on the product page.
                <a :href="href('CreateAttribute')" target="_blank" rel="noopener">Add a new size or colour</a> ·
                <button type="button" class="btn btn-link btn-sm p-0 align-baseline" @click="refresh_lists">refresh</button>
              </p>
              <div class="row">
                <div v-for="a in attribute_boxes" :key="a.id" class="col-md-6 mb-3">
                  <label>{{ a.name }}</label>
                  <select-input :name="`_attribute_${a.id}`" multiple :value="a.chosen" :data_list="a.list" :placeholder="`Choose ${a.name.toLowerCase()}…`" @change="choose(a, $event)" />
                </div>
              </div>
              <variant-table v-if="package_key === 'pro'" :boxes="chosen_boxes" :saved="saved_variants" :images="saved_images" @update:on="by_variant = $event" />
            </template>
          </section>
        </div>
      </div>
      <div class="card-footer form-actions">
        <span class="form-actions-hint">
          {{ param_id ? "Editing an existing record" : "Creating a new record" }}
        </span>
        <router-link class="btn btn-light" :to="{ name: `All${setup.route_prefix}` }">Cancel</router-link>
        <button type="submit" class="btn btn-primary" :disabled="submitting">
          <span v-if="submitting" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
          <i v-else class="fa-solid fa-check" aria-hidden="true"></i>
          {{ param_id ? "Save changes" : `Create ${singularLower}` }}
        </button>
      </div>
    </div>
  </form>
</template>

<script>
import { mapActions, mapState } from "pinia";
import { store } from "../store";
import SelectInput from "@/GlobalComponents/FormComponents/SelectInput.vue";
import VariantTable from "./VariantTable.vue";
import setup from "../setup";
import form_fields from "../setup/form_fields";
import { category_tree } from "@/shared/helpers/category_tree";
import { is_late } from "@/shared/helpers/form_order";
import { auth_store } from "@/GlobalStore/auth_store";
import { humanize, humanizeWords } from "@/shared/helpers/humanize";

// Pro product form: selects filled from other modules (API path, title)
const LOOKUPS = {
  brand_id: { url: "brands", title: "Brand" },
  model_id: { url: "product-models", title: "Model" },
  unit_id: { url: "units", title: "Unit" },
  warranty_id: { url: "product-warranties", title: "Warranty" },
  flag_id: { url: "flags", title: "Flag" },
};

export default {
  components: { SelectInput, VariantTable },
  data: () => ({
    setup,
    form_fields,
    param_id: null,
    submitting: false,
    attributes: [],
    attribute_option_ids: [],
    tab: "basic",
    by_variant: false,
  }),
  created: function () {
    this.param_id = this.$route.params.id ?? null;
    this.reset_fields();
  },
  mounted: async function () {
    // Load FK select options first, then populate edit values.
    // This order guarantees data_list exists when value is set,
    // so the select component can resolve the label immediately.
    await this.loadSelectOptions();
    if (this.param_id) {
      await this.set_fields(this.param_id);
    }
  },
  methods: {
    ...mapActions(store, {
      create: "create",
      update: "update",
      details: "details",
      get_all: "get_all",
      set_only_latest_data: "set_only_latest_data",
    }),
    loadSelectOptions: async function () {
      const jobs = [];
      if (this.shows("category_id")) jobs.push(this.load_categories());
      for (const [name, look] of Object.entries(LOOKUPS)) if (this.shows(name)) jobs.push(this.load_lookup(name, look));
      if (this.has_attributes) jobs.push(this.load_attributes());
      await Promise.all(jobs);
    },
    // Fields with `packages` in form_fields only show in those packages
    shows(name) {
      const field = this.form_fields.find((f) => f.name === name);
      return Boolean(field) && (!field.packages || field.packages.includes(this.package_key));
    },
    load_categories: async function () {
      try {
        const res = await axios.get("product-categories?get_all=1&limit=1000&status=active");
        this.form_fields.find((f) => f.name === "category_id").data_list = [
          { label: "— Select category —", value: "" },
          ...category_tree(res.data?.data),
        ];
      } catch (e) {
        console.warn("Failed to load categories", e);
      }
    },
    load_attributes: async function () {
      try {
        const res = await axios.get("attributes?get_all=1&limit=1000&status=active");
        this.attributes = (res.data?.data ?? [])
          .map((a) => ({ ...a, options: (a.options ?? []).filter((o) => o.is_active === "yes") }))
          .filter((a) => a.options.length);
      } catch (e) {
        console.warn("Failed to load attributes", e);
      }
    },
    // Brand, model, unit, warranty, flag: `{ label, value }` list for the select
    load_lookup: async function (name, look) {
      try {
        const res = await axios.get(`${look.url}?get_all=1&limit=1000&status=active`);
        const rows = res.data?.data ?? [];
        const field = this.form_fields.find((f) => f.name === name);
        field.data_list = [{ label: `— Select ${look.title.toLowerCase()} —`, value: "" }, ...rows.map((r) => ({ label: r.name, value: r.id }))];
      } catch (e) {
        console.warn(`Failed to load ${look.title}`, e);
      }
    },
    refresh_lists: async function () {
      const keep = Object.fromEntries(this.form_fields.map((f) => [f.name, f.value]));
      await this.loadSelectOptions();
      this.form_fields.forEach((f) => (f.value = keep[f.name]));
    },
    href(route) {
      return this.$router.resolve({ name: route }).href;
    },
    choose(box, ids) {
      const own = box.list.map((o) => o.value);
      this.attribute_option_ids = [...this.attribute_option_ids.filter((id) => !own.includes(id)), ...ids];
    },
    /** The server refused a box: open the part it is in */
    show_error() {
      const key = this.$el.querySelector(".error.text-warning")?.closest("[data-tab]")?.dataset.tab;
      if (key) this.tab = key;
    },
    reset_fields: function () {
      this.form_fields.forEach((item) => {
        item.value = item.name === "is_featured" ? "0" : item.default ?? "";
      });
    },
    set_fields: async function (id) {
      this.param_id = id;
      await this.details(id);
      this.attribute_option_ids = (this.item?.attribute_options ?? []).map((o) => o.id);
      if (this.item) {
        this.form_fields.forEach((field, index) => {
          Object.entries(this.item).forEach(([key, val]) => {
            if (field.name == key) {
              // FK select fields: API returns the relation object instead of the raw ID.
              // Extract .id so the select component can match it against data_list values.
              if (
                field.type === "select" &&
                field.api_end_point &&
                typeof val === "object" &&
                val !== null &&
                val.id !== undefined
              ) {
                this.form_fields[index].value = val.id;
              } else if (field.default !== undefined) {
                // Yes/No switches arrive as 0/1 (or true/false)
                this.form_fields[index].value = val ? "1" : "0";
              } else if (field.lookup) {
                this.form_fields[index].value = val ?? "";
              } else {
                this.form_fields[index].value = val;
              }
            }

            // Rich-text fields: push the value into Summernote once it is ready
            // (until then TextEditor sets it itself when it finishes loading)
            if ((field.type === "textarea" || field.type === "editor") && field.name == key) {
              const $editor = $(`#${field.name}`);
              if ($editor.next(".note-editor").length) $editor.summernote("code", val ?? "");
            }
          });
        });
      }
    },

    syncEditors: function () {
      // Flush Summernote content into the hidden textarea for every editor field
      // so new FormData(form) captures the typed content at submit time.
      this.form_fields.forEach((field) => {
        if (field.type === "textarea" || field.type === "editor") {
          try {
            const content = $(`#${field.name}`).summernote("code");
            const el = document.getElementById(field.name);
            if (el) el.value = content;
          } catch (_) {}
        }
      });
    },
    submitHandler: async function ($event) {
      if (this.submitting) return;
      this.submitting = true;
      this.set_only_latest_data(true);
      this.syncEditors();
      try {
        if (this.param_id) {
          let response = await this.update($event);
          if ([200, 201].includes(response.status)) {
            window.s_alert("Data successfully updated");
            this.$router.push({ name: `Details${this.setup.route_prefix}` });
          }
        } else {
          let response = await this.create($event);
          if ([200, 201].includes(response.status)) {
            window.s_alert("Data Successfully Created");
            this.$router.push({ name: `All${this.setup.route_prefix}` });
          }
        }
      } finally {
        this.submitting = false;
        this.show_error();   // the message itself is written by axios_setup.js
      }
    },
  },

  computed: {
    ...mapState(store, {
      item: "item",
    }),
    ...mapState(auth_store, ["auth_info", "has_permission"]),
    package_key() {
      return this.auth_info?.package?.key;
    },
    visible_fields() {
      // with sizes and colours the stock is written there
      return this.form_fields.filter((field) => (!field.packages || field.packages.includes(this.package_key)) && !(field.name === "quantity" && this.by_variant));
    },
    /** Parts of the form: the sections of form_fields, then sizes and colours, pictures, and the text editors last */
    tabs() {
      const ICONS = { basic: "fa-solid fa-box", "Storefront details": "fa-solid fa-store", Classification: "fa-solid fa-tags", "Measurements & fabric": "fa-solid fa-ruler", "Stock & cost": "fa-solid fa-warehouse", "Other settings": "fa-solid fa-sliders" };
      const parts = [{ key: "basic", title: "Basic", icon: ICONS.basic, fields: [] }];
      const own = { files: [], editors: [] };
      this.visible_fields.forEach((field) => {
        if (is_late(field)) return own[field.type === "file" ? "files" : "editors"].push(field);
        if (field.section) parts.push({ key: field.section.toLowerCase().replace(/[^a-z]+/g, "-"), title: field.section, icon: ICONS[field.section] ?? "fa-solid fa-circle", fields: [] });
        parts.at(-1).fields.push(field);
      });
      if (this.has_attributes && this.attributes.length) parts.splice(1, 0, { key: "attributes", title: "Sizes and colours", icon: "fa-solid fa-palette" });
      if (own.files.length) parts.push({ key: "pictures", title: "Pictures", icon: "fa-regular fa-image", fields: own.files });
      if (own.editors.length) parts.push({ key: "texts", title: "Description", icon: "fa-solid fa-align-left", fields: own.editors });
      return parts;
    },
    chosen_boxes() {
      return this.attribute_boxes.map((a) => ({ name: a.name, values: a.list.filter((o) => a.chosen.includes(o.value)).map((o) => o.label) }));
    },
    saved_variants() {
      return this.param_id && this.item?.slug === this.param_id ? this.item.variants ?? [] : [];
    },
    saved_images() {
      return this.param_id && this.item?.slug === this.param_id ? [this.item.image ?? []].flat() : [];
    },
    attribute_boxes() {
      return this.attributes.map((a) => ({
        id: a.id,
        name: a.name,
        list: a.options.map((o) => ({ label: o.option_value, value: o.id, color: o.color_code })),
        chosen: a.options.map((o) => o.id).filter((id) => this.attribute_option_ids.includes(id)),
      }));
    },
    quick_links() {
      return [
        { route: "CreateBrand", label: "brand" },
        { route: "CreateProductModel", label: "model" },
        { route: "CreateUnit", label: "unit" },
        { route: "CreateProductWarranty", label: "warranty" },
        { route: "CreateFlag", label: "flag" },
        { route: "CreateProductCategory", label: "category" },
      ];
    },
    has_attributes() {
      return this.has_permission("attribute-view");
    },
    singular() {
      return humanize(this.setup.prefix);
    },
    singularLower() {
      return this.singular.toLowerCase();
    },
    pageTitle() {
      return humanizeWords(this.param_id ? this.setup.edit_page_title : this.setup.create_page_title);
    },
    pageSubtitle() {
      return this.param_id
        ? `Update the ${this.singularLower} and save your changes.`
        : `Fill in the details to create a new ${this.singularLower}.`;
    },
  },
};
</script>

<style scoped>
.pf { min-height: 380px; }
.pf-tabs { display: flex; flex-wrap: wrap; gap: 0 4px; margin-bottom: 24px; border-bottom: 1px solid var(--border-color); }
.pf-tab { display: flex; align-items: center; gap: 8px; margin-bottom: -1px; padding: 11px 12px; border: 0; border-bottom: 2px solid transparent; background: none; color: var(--text-secondary); font-size: 0.85rem; font-weight: 500; white-space: nowrap; }
.pf-tab i { opacity: 0.8; }
.pf-tab:hover { color: var(--text-primary); }
.pf-tab.on { border-bottom-color: var(--primary-color); color: var(--primary-color); font-weight: 600; }
@media (max-width: 767px) { .pf-tabs { flex-wrap: nowrap; overflow-x: auto; } .pf-tab { flex: none; } }
</style>
