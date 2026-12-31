<template>
  <Shell :title="$t('যোগাযোগ')">
    <PageBar :trail="[{ label: $t('হোম'), href: '/' }, { label: $t('যোগাযোগ') }]" />
    <div class="bz-wrap bz-section">
      <div class="bz-authbox">
        <template v-if="sent">
          <h1>{{ $t("মেসেজ পাঠানো হয়েছে") }}</h1>
          <p class="sub" role="status">{{ $t("ধন্যবাদ! আমরা শিগগিরই আপনার সঙ্গে যোগাযোগ করব।") }}</p>
          <Link href="/shop" class="bz-btn lg block">{{ $t("সব পণ্য") }}</Link>
        </template>
        <template v-else>
          <h1>{{ $t("আমাদের লিখুন") }}</h1>
          <p class="sub">{{ $t("প্রশ্ন, অভিযোগ বা পাইকারি অর্ডার, যা-ই হোক জানান।") }}</p>
          <form @submit.prevent="submit">
            <label class="bz-field"><span class="req-text">{{ $t("নাম") }}</span>
              <input v-model.trim="form.name" class="bz-input" name="name" required maxlength="120" autocomplete="name" />
              <small v-if="form.errors.name" class="bz-error">{{ form.errors.name }}</small>
            </label>
            <label class="bz-field"><span class="req-text">{{ $t("মোবাইল নম্বর") }}</span>
              <input v-model.trim="form.phone" class="bz-input" name="phone" required type="tel" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" />
              <small v-if="form.errors.phone" class="bz-error">{{ form.errors.phone }}</small>
            </label>
            <label class="bz-field"><span class="req-text">{{ $t("কী বিষয়ে") }}</span>
              <select v-model="form.topic" class="bz-input" name="topic">
                <option value="question">{{ $t("প্রশ্ন") }}</option><option value="complaint">{{ $t("অভিযোগ") }}</option><option value="wholesale">{{ $t("পাইকারি") }}</option><option value="other">{{ $t("অন্যান্য") }}</option>
              </select>
            </label>
            <label class="bz-field"><span class="req-text">{{ $t("আপনার মেসেজ") }}</span>
              <textarea v-model.trim="form.message" class="bz-input" name="message" required minlength="5" maxlength="2000" rows="5"></textarea>
              <small v-if="form.errors.message" class="bz-error">{{ form.errors.message }}</small>
            </label>
            <!-- people do not see this one, robots fill it in -->
            <input v-model="form.website" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position: absolute; left: -9999px" />
            <button class="bz-btn lg block" :disabled="form.processing">{{ form.processing ? $t("অপেক্ষা করুন…") : $t("মেসেজ পাঠান") }}</button>
          </form>
        </template>
      </div>
    </div>
  </Shell>
</template>

<script setup>
import { ref } from "vue";
import { useForm } from "@inertiajs/vue3";
import Shell from "./Components/Shell.vue";
import PageBar from "./Components/PageBar.vue";

const props = defineProps({ shop: Object, visitor: { type: Object, default: null } });
const form = useForm({ name: props.visitor?.name || "", phone: props.visitor?.phone || "", topic: "question", message: "", website: "" });
const sent = ref(false);
const submit = () => form.post("/contact", { preserveScroll: true, onSuccess: () => (sent.value = true) });
</script>
