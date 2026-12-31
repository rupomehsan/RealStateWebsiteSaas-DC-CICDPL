<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Opening balance', 'শুরুর ব্যালেন্স')" />
    <opening @done="$router.push({ name: 'BooksHome' })" />
  </div>
</template>

<script setup>
import Opening from "./Opening.vue";
import { say } from "./books.js";
</script>
