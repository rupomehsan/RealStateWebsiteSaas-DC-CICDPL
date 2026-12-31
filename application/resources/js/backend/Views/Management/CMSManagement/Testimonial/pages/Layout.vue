<template>
    <!-- keyed: going from create to edit must open a fresh form -->
    <router-view :key="$route.name"></router-view>
</template>

<script>
import { fitPackage } from "../setup/simple";

export default {
    created: fitPackage,
}
</script>

<style></style>
