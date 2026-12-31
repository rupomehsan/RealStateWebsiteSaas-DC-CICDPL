<template>
  <div class="ci-color">
    <input :id="name" type="color" class="form-control form-control-square" :value="color || '#ffffff'" :class="{ none: !color }" @input="color = $event.target.value" />
    <button v-if="color" type="button" class="btn btn-light btn-sm" @click="color = ''">Clear</button>
    <small v-else class="text-muted">Not set</small>
    <input type="hidden" :name="name" :value="color" />
  </div>
</template>

<script>
/** The browser's colour box always has a colour (black when untouched); this one can also be "not set". */
export default {
  props: { name: { type: String, required: true }, value: { type: String, default: "" } },
  data: () => ({ color: "" }),
  watch: {
    value: {
      immediate: true,
      handler(value) {
        this.color = /^#[0-9a-f]{6}$/i.test(value || "") ? value : "";
      },
    },
  },
};
</script>

<style scoped>
.ci-color { display: flex; align-items: center; gap: 10px; }
.none { opacity: 0.45; }
</style>
