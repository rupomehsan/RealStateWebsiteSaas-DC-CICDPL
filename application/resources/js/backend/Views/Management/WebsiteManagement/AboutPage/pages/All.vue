<template>
  <single-page :api="setup.api_end_point" :fields="form_fields" title="About us" subtitle='The "About us" page of your website.' view="/page/about" />
</template>

<script>
import SinglePage from "@/shared/components/SinglePage.vue";
import setup from "../setup";
import form_fields from "../setup/form_fields";

export default {
  components: { SinglePage },
  data: () => ({ setup, form_fields }),
};
</script>
