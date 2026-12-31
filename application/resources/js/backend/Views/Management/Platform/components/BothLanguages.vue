<template>
  <div class="row g-2">
    <div v-for="lang in LANGS" :key="lang.code" class="col-md-6">
      <label class="form-label small text-muted mb-1" :for="`${id}-${lang.code}`"><span v-if="label">{{ label }}</span><span v-if="label"> · </span><span translate="no">{{ lang.name }}</span></label>
      <input v-if="!rows" :id="`${id}-${lang.code}`" :value="modelValue?.[lang.code] || ''" :lang="lang.code" :maxlength="maxlength" class="form-control" @input="change(lang.code, $event.target.value)" />
      <textarea v-else :id="`${id}-${lang.code}`" :value="modelValue?.[lang.code] || ''" :lang="lang.code" :rows="rows" :maxlength="maxlength" class="form-control" @input="change(lang.code, $event.target.value)"></textarea>
    </div>
  </div>
</template>

<script>
/** One text in Bangla and English: v-model is {bn, en}. */
export default {
  props: { modelValue: { type: Object, default: null }, id: { type: String, required: true }, label: { type: String, default: "" }, rows: { type: Number, default: 0 }, maxlength: { type: Number, default: 2000 } },
  emits: ["update:modelValue"],
  data: () => ({ LANGS: [{ code: "bn", name: "বাংলা" }, { code: "en", name: "English" }] }),
  methods: {
    change(code, value) {
      this.$emit("update:modelValue", { bn: this.modelValue?.bn || "", en: this.modelValue?.en || "", [code]: value });
    },
  },
};
</script>
