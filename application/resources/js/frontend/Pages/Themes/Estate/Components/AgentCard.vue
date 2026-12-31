<template>
  <article class="es-agent">
    <span class="es-face"><img v-if="a.photo" :src="url(a.photo)" :alt="a.name" loading="lazy" /><template v-else>{{ Array.from(a.name)[0] }}</template></span>
    <div>
      <h3>{{ a.name }}</h3>
      <p v-if="a.designation" class="bz-muted">{{ a.designation }}</p>
      <p v-if="full && a.bio">{{ a.bio }}</p>
      <div class="es-reach">
        <a v-if="a.phone" :href="`tel:${tel(a.phone)}`"><i class="fa-solid fa-phone" aria-hidden="true"></i> {{ a.phone }}</a>
        <a v-if="a.whatsapp" :href="`https://wa.me/${a.whatsapp}`" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp</a>
        <a v-if="a.email" :href="`mailto:${a.email}`"><i class="fa-regular fa-envelope" aria-hidden="true"></i> {{ $t("ইমেইল") }}</a>
        <a v-if="a.facebook" :href="a.facebook" target="_blank" rel="noopener"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i> Facebook</a>
        <a v-if="a.linkedin" :href="a.linkedin" target="_blank" rel="noopener"><i class="fa-brands fa-linkedin-in" aria-hidden="true"></i> LinkedIn</a>
      </div>
    </div>
  </article>
</template>

<script setup>
import { url } from "../../Business/cart.js";
import { tel } from "../estate.js";

defineProps({ a: { type: Object, required: true }, full: Boolean });
</script>
