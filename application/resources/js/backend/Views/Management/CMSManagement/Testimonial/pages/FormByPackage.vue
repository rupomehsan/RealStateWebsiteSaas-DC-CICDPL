<template>
  <component :is="form" />
</template>

<script setup>
import { isSimple } from "../setup/simple";
import Form from "./Form.vue";
import ReviewForm from "./ReviewForm.vue";

const form = isSimple() ? ReviewForm : Form;
</script>
