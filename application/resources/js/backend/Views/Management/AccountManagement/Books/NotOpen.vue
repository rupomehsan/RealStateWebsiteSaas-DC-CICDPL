<template>
  <div class="box">
    <p>{{ say("Start the accounts first. It takes one form.", "আগে হিসাব শুরু করুন। একটা ফর্ম পূরণ করলেই হবে।") }}</p>
    <router-link :to="{ name: 'BooksHome' }" class="btn btn-primary btn-sm">{{ say("Go to Accounts", "হিসাব পেজে যান") }}</router-link>
  </div>
</template>

<script setup>
import { say } from "./books.js";
</script>
