<template>
  <article class="es-card">
    <Link :href="`/projects/${p.slug}`" class="es-pic" tabindex="-1" aria-hidden="true">
      <img v-if="p.image" :src="url(p.image)" alt="" loading="lazy" /><i v-else class="fa-solid fa-city" aria-hidden="true"></i>
      <span class="es-tag">{{ $t(STAGE[p.stage]) }}</span>
    </Link>
    <div class="es-body">
      <h3><Link :href="`/projects/${p.slug}`">{{ p.title }}</Link></h3>
      <p v-if="p.location" class="es-place"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ p.location }}</p>
      <p v-if="p.short" class="bz-muted">{{ p.short }}</p>
      <ul class="es-facts">
        <li v-if="p.units"><i class="fa-solid fa-door-open" aria-hidden="true"></i> {{ p.units }} {{ $t("ইউনিট") }}</li>
        <li v-if="p.handover"><i class="fa-solid fa-key" aria-hidden="true"></i> {{ month(p.handover) }}</li>
        <li v-if="p.price"><i class="fa-solid fa-tag" aria-hidden="true"></i> {{ $t("শুরু") }} {{ price(p.price) }}</li>
      </ul>
    </div>
  </article>
</template>

<script setup>
import { url } from "../../Business/cart.js";
import { month, price, STAGE } from "../estate.js";

defineProps({ p: { type: Object, required: true } });
</script>
