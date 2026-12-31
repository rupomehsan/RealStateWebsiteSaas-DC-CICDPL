<template>
  <article class="es-card" :class="{ closed }">
    <Link :href="`/properties/${p.slug}`" class="es-pic" tabindex="-1" aria-hidden="true">
      <img v-if="p.image" :src="url(p.image)" alt="" loading="lazy" /><i v-else class="fa-solid fa-building" aria-hidden="true"></i>
      <span class="es-tag">{{ $t(PURPOSE[p.purpose]) }}</span>
      <span v-if="p.availability !== 'available'" class="es-tag state">{{ $t(STATE[p.availability]) }}</span>
    </Link>
    <div class="es-body">
      <b class="es-price">{{ price(p.price) }}<small v-if="p.price && p.price_note">{{ p.price_note }}</small></b>
      <h3><Link :href="`/properties/${p.slug}`">{{ p.title }}</Link></h3>
      <p v-if="p.location" class="es-place"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ p.location }}</p>
      <ul class="es-facts">
        <li v-if="p.beds"><i class="fa-solid fa-bed" aria-hidden="true"></i> {{ $t("{n} বেড", { n: p.beds }) }}</li>
        <li v-if="p.baths"><i class="fa-solid fa-bath" aria-hidden="true"></i> {{ $t("{n} বাথ", { n: p.baths }) }}</li>
        <li v-if="p.size"><i class="fa-solid fa-ruler-combined" aria-hidden="true"></i> {{ number(p.size) }} {{ $t("বর্গফুট") }}</li>
        <li v-if="p.land"><i class="fa-solid fa-vector-square" aria-hidden="true"></i> {{ p.land }}</li>
      </ul>
    </div>
  </article>
</template>

<script setup>
import { computed } from "vue";
import { url } from "../../Business/cart.js";
import { number, price, PURPOSE, STATE } from "../estate.js";

const props = defineProps({ p: { type: Object, required: true } });
const closed = computed(() => ["sold", "rented"].includes(props.p.availability));
</script>
