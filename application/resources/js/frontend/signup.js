// The signup form inside the marketing layout (views/saas/marketing/signup.blade.php).
// Its own small entry: app.js brings the shops' global styles, which would repaint the site's header and footer.
import '../required.css';
import { createApp } from "vue";
import Signup from "./Pages/Saas/Signup.vue";
import i18n, { locale } from "./Shared/i18n.js";

locale.value = document.documentElement.lang === "en" ? "en" : "bn";   // the language the server wrote the page in

createApp(Signup, JSON.parse(document.getElementById("signup-props").textContent)).use(i18n).mount("#signup");
