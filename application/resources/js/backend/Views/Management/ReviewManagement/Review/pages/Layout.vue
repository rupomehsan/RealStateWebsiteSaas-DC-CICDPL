<template>
    <!-- keyed: going from create to edit must open a fresh form -->
    <router-view :key="$route.name"></router-view>
</template>

<script>
import { auth_store } from "@/GlobalStore/auth_store";

/** Product reviews show on the Professional storefront only. Basic and Medium show the ones of the Testimonial module. */
export default {
    created() {
        if (auth_store().auth_info?.package?.key === "pro") return;
        this.$router.replace({ name: this.$route.name === "CreateReview" ? "CreateTestimonial" : "AllTestimonial" });
    },
}
</script>

<style></style>
