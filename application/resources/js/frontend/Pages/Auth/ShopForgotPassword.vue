<template>
  <shop-shell :shop="shop" :title="t('নতুন পাসওয়ার্ড নিন')">
    <form class="sl-form" @submit.prevent="submit">
      <h1>{{ t("নতুন পাসওয়ার্ড নিন") }}</h1>
      <p class="sl-sub">{{ help }}</p>
      <div v-if="error" class="sl-error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ error }}</div>

      <template v-if="step === 'email'">
        <label for="fp-email">{{ t("ইমেইল") }}</label>
        <input id="fp-email" v-model.trim="email" type="email" autocomplete="username" placeholder="name@example.com" required />
      </template>
      <template v-else-if="step === 'code'">
        <label for="fp-code">{{ t("৬ অঙ্কের কোড") }}</label>
        <input id="fp-code" v-model.trim="code" class="sl-code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required />
      </template>
      <template v-else-if="step === 'password'">
        <label for="fp-pass">{{ t("নতুন পাসওয়ার্ড") }}</label>
        <input id="fp-pass" v-model="password" type="password" autocomplete="new-password" minlength="8" maxlength="100" required />
        <div class="sl-row"><label for="fp-again">{{ t("আবার লিখুন") }}</label></div>
        <input id="fp-again" v-model="again" type="password" autocomplete="new-password" required />
      </template>

      <a v-if="step === 'done'" class="sl-go" href="/login">{{ t("লগইন করুন") }}</a>
      <button v-else class="sl-go" :disabled="loading">{{ loading ? t("একটু অপেক্ষা করুন…") : button }}</button>
      <p v-if="step !== 'done'" class="sl-note"><a v-if="step === 'code'" href="#" @click.prevent="step = 'email'; error = ''">{{ t("কোড আসেনি? আবার পাঠান") }}</a><Link v-else href="/login">{{ t("লগইনে ফিরে যান") }}</Link></p>
    </form>
  </shop-shell>
</template>

<script>
import { t, addMessages } from "../../Shared/i18n.js";
import ShopShell, { post } from "./Components/ShopShell.vue";

addMessages("en", {
  "নতুন পাসওয়ার্ড নিন": "Get a new password",
  "আপনার অ্যাডমিন ইমেইল দিন। সেখানে একটি কোড পাঠাব।": "Enter your admin e-mail. We will send a code to it.",
  "{email} এই ওয়েবসাইটের অ্যাডমিন হলে সেখানে একটি কোড গেছে। Spam ফোল্ডারও দেখুন।": "If {email} is an admin of this shop, a code is on its way. Look in the spam folder too.",
  "কমপক্ষে ৮ অক্ষরের নতুন পাসওয়ার্ড দিন।": "Choose a new password of at least 8 characters.",
  "পাসওয়ার্ড বদলে গেছে। এখন লগইন করতে পারেন।": "Your password is changed. You can log in now.",
  "৬ অঙ্কের কোড": "6-digit code",
  "নতুন পাসওয়ার্ড": "New password",
  "আবার লিখুন": "Type it again",
  "লগইন করুন": "Log in",
  "একটু অপেক্ষা করুন…": "One moment…",
  "কোড আসেনি? আবার পাঠান": "No code? Send it again",
  "লগইনে ফিরে যান": "Back to login",
  "কোড পাঠান": "Send code",
  "কোড যাচাই করুন": "Check code",
  "পাসওয়ার্ড বদলান": "Change password",
  "সঠিক ইমেইল দিন।": "Enter a valid e-mail.",
  "কোডটি ভুল বা মেয়াদ শেষ।": "The code is wrong or has expired.",
  "পাসওয়ার্ড দুটি মেলেনি।": "The two passwords are not the same.",
  "সময় শেষ হয়ে গেছে। আবার কোড নিন।": "Time is up. Ask for a new code.",
});

export default {
  components: { ShopShell },
  props: { shop: { type: Object, required: true } },
  setup: () => ({ t }),
  data: () => ({ step: "email", email: "", code: "", token: "", password: "", again: "", loading: false, error: "" }),
  computed: {
    help() {
      return {
        email: t("আপনার অ্যাডমিন ইমেইল দিন। সেখানে একটি কোড পাঠাব।"),
        code: t("{email} এই ওয়েবসাইটের অ্যাডমিন হলে সেখানে একটি কোড গেছে। Spam ফোল্ডারও দেখুন।", { email: this.email }),
        password: t("কমপক্ষে ৮ অক্ষরের নতুন পাসওয়ার্ড দিন।"),
        done: t("পাসওয়ার্ড বদলে গেছে। এখন লগইন করতে পারেন।"),
      }[this.step];
    },
    button() {
      return { email: t("কোড পাঠান"), code: t("কোড যাচাই করুন"), password: t("পাসওয়ার্ড বদলান") }[this.step];
    },
  },
  methods: {
    async submit() {
      this.loading = true;
      this.error = "";
      try {
        await this[`${this.step}Step`]();
      } catch (e) {
        this.error = e.message;
      } finally {
        this.loading = false;
      }
    },
    async emailStep() {
      if (!(await post("send-otp", { email: this.email }))) throw new Error(t("সঠিক ইমেইল দিন।"));
      this.code = "";
      this.step = "code";
    },
    async codeStep() {
      const data = await post("verify-otp", { email: this.email, code: this.code });
      if (!data) throw new Error(t("কোডটি ভুল বা মেয়াদ শেষ।"));
      this.token = data.token;
      this.step = "password";
    },
    async passwordStep() {
      if (this.password !== this.again) throw new Error(t("পাসওয়ার্ড দুটি মেলেনি।"));
      const done = await post("reset-password", { email: this.email, token: this.token, password: this.password, password_confirmation: this.again });
      if (!done) {
        this.step = "email";
        throw new Error(t("সময় শেষ হয়ে গেছে। আবার কোড নিন।"));
      }
      this.step = "done";
    },
  },
};
</script>
