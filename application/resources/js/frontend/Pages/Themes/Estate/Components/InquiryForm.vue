<template>
  <div v-if="sent" class="es-sent" role="status">
    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
    <h3>{{ $t("ধন্যবাদ! আপনার মেসেজ পেয়েছি।") }}</h3>
    <p>{{ $t("শিগগিরই ফোন করব।") }}</p>
    <button type="button" class="bz-btn soft" @click="sent = false">{{ $t("আরেকটা পাঠান") }}</button>
  </div>
  <form v-else class="es-form" @submit.prevent="send">
    <label>{{ $t("নাম") }}<input v-model.trim="form.name" class="bz-input" name="name" required maxlength="150" autocomplete="name" /><small v-if="form.errors.name">{{ form.errors.name }}</small></label>
    <label>{{ $t("ফোন নম্বর") }}<input v-model.trim="form.phone" class="bz-input" name="phone" type="tel" required maxlength="30" autocomplete="tel" placeholder="01XXXXXXXXX" /><small v-if="form.errors.phone">{{ form.errors.phone }}</small></label>
    <label>{{ $t("ইমেইল (না দিলেও চলবে)") }}<input v-model.trim="form.email" class="bz-input" name="email" type="email" maxlength="100" autocomplete="email" /><small v-if="form.errors.email">{{ form.errors.email }}</small></label>
    <label>{{ $t("কী জানতে চান") }}
      <select v-model="form.inquiry_type" class="bz-input" name="inquiry_type">
        <option value="general">{{ $t("অন্য কিছু") }}</option><option value="visit">{{ $t("ভিজিট করতে চাই") }}</option><option value="price">{{ $t("দাম জানতে চাই") }}</option><option value="booking">{{ $t("বুকিং দিতে চাই") }}</option>
      </select>
    </label>
    <label v-if="form.inquiry_type === 'visit'">{{ $t("কোন দিন আসতে চান") }}<input v-model="form.visit_date" class="bz-input" name="visit_date" type="date" /><small v-if="form.errors.visit_date">{{ form.errors.visit_date }}</small></label>
    <label>{{ $t("মেসেজ") }}<textarea v-model.trim="form.message" class="bz-input" name="message" rows="4" maxlength="2000"></textarea><small v-if="form.errors.message">{{ form.errors.message }}</small></label>
    <!-- people do not see this one, robots fill it in -->
    <input v-model="form.website" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position: absolute; left: -9999px" />
    <button class="bz-btn block" :disabled="form.processing">{{ form.processing ? $t("অপেক্ষা করুন…") : $t("পাঠান") }}</button>
  </form>
</template>

<script setup>
import { ref } from "vue";
import { useForm } from "@inertiajs/vue3";
import { trackWhenReady } from "../../../../Shared/marketing.js";

const props = defineProps({ property: { type: String, default: "" }, project: { type: String, default: "" }, kind: { type: String, default: "general" } });
const form = useForm({ name: "", phone: "", email: "", inquiry_type: props.kind, visit_date: "", message: "", property: props.property, project: props.project, website: "" });
const sent = ref(false);
const send = () => form.transform((d) => ({ ...d, visit_date: d.inquiry_type === "visit" ? d.visit_date : "" })).post("/inquiry", {
  preserveScroll: true, preserveState: true,
  onSuccess: () => { sent.value = true; trackWhenReady("Lead", { content_name: props.property || props.project || "contact" }); form.reset("message", "visit_date"); },
});
</script>
