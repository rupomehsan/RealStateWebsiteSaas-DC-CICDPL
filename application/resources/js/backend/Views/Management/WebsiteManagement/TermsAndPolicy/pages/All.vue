<template>
  <single-page :api="setup.api_end_point" :fields="form_fields" title="Terms and policy" subtitle='Each text gets its own page, linked at the bottom of your website. Leave one empty to hide it.' view="/page/terms" />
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
