<template>
  <shop-shell :shop="shop" :title="t('অ্যাডমিন লগইন')">
      <form class="sl-form" @submit.prevent="login">
        <h1>{{ t("অ্যাডমিন লগইন") }}</h1>
        <p class="sl-sub">{{ t("{name} ওয়েবসাইট চালাতে লগইন করুন।", { name: shop.name }) }}</p>

        <div v-if="error" class="sl-error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ error }}</div>

        <label for="sl-email">{{ t("ইমেইল") }}</label>
        <input id="sl-email" v-model.trim="email" type="email" name="email" autocomplete="username" placeholder="name@example.com" required />

        <div class="sl-row"><label for="sl-pass">{{ t("পাসওয়ার্ড") }}</label><Link href="/forgot-password">{{ t("পাসওয়ার্ড ভুলে গেছেন?") }}</Link></div>
        <div class="sl-pass">
          <input id="sl-pass" v-model="password" :type="show ? 'text' : 'password'" name="password" autocomplete="current-password" required />
          <button type="button" :aria-label="show ? t('পাসওয়ার্ড লুকান') : t('পাসওয়ার্ড দেখুন')" @click="show = !show"><i class="fa-solid" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i></button>
        </div>

        <label class="sl-check"><input v-model="remember" type="checkbox" /> {{ t("এই ডিভাইসে আমার ইমেইল মনে রাখুন") }}</label>

        <button class="sl-go" :disabled="loading">{{ loading ? t("লগইন হচ্ছে…") : t("লগইন করুন") }}</button>
        <p class="sl-note">{{ t("প্রপার্টি খুঁজছেন?") }} <a href="/">{{ t("ওয়েবসাইটে যান") }}</a></p>
      </form>
  </shop-shell>
</template>

<script>
import { auth_store } from "../../GlobalStore/auth_store";
import { t, addMessages } from "../../Shared/i18n.js";
import ShopShell, { post } from "./Components/ShopShell.vue";

addMessages("en", {
  "অ্যাডমিন লগইন": "Admin login",
  "{name} ওয়েবসাইট চালাতে লগইন করুন।": "Log in to run {name}.",
  "পাসওয়ার্ড": "Password",
  "পাসওয়ার্ড ভুলে গেছেন?": "Forgot password?",
  "পাসওয়ার্ড লুকান": "Hide password",
  "পাসওয়ার্ড দেখুন": "Show password",
  "এই ডিভাইসে আমার ইমেইল মনে রাখুন": "Remember my e-mail on this device",
  "লগইন হচ্ছে…": "Logging in…",
  "লগইন করুন": "Log in",
  "প্রপার্টি খুঁজছেন?": "Looking for a property?",
  "ওয়েবসাইটে যান": "Go to the website",
  "ইমেইল বা পাসওয়ার্ড ঠিক নেই। আবার দেখে লিখুন।": "The e-mail or password is not right. Check them and try again.",
});

const SAVED = "rememberedCredentials";

export default {
  components: { ShopShell },
  props: { shop: { type: Object, required: true } },
  setup: () => ({ t }),
  data: () => ({ email: "", password: "", remember: false, show: false, loading: false, error: "" }),
  async created() {
    try {
      const saved = JSON.parse(localStorage.getItem(SAVED));
      if (saved?.email) [this.email, this.remember] = [saved.email, true];
    } catch {
      localStorage.removeItem(SAVED);
    }

    if (localStorage.getItem("auth_token") && localStorage.getItem("auth_role")) {
      const auth = auth_store();
      try {
        await auth.check_is_auth();
      } catch {
        /* an old token: log in again */
      }
      if (this.loading) return;
      if (auth.is_auth) window.location.href = "/admin#/dashboard";
      else ["auth_token", "auth_role"].forEach((k) => localStorage.removeItem(k));
    }
  },
  methods: {
    async login() {
      this.loading = true;
      this.error = "";
      if (this.remember) localStorage.setItem(SAVED, JSON.stringify({ email: this.email }));
      else localStorage.removeItem(SAVED);

      try {
        const data = await post("login", { email: this.email, password: this.password });
        if (!data?.access_token || !data.user?.role_id) throw new Error(t("ইমেইল বা পাসওয়ার্ড ঠিক নেই। আবার দেখে লিখুন।"));
        localStorage.setItem("auth_token", data.access_token);
        localStorage.setItem("auth_role", data.user.role_id);
        sessionStorage.removeItem("prevurl");
        window.location.href = "/admin#/dashboard";
      } catch (e) {
        this.error = e.message;
        this.loading = false;
      }
    },
  },
};
</script>
