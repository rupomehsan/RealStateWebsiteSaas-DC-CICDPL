<template>
  <!-- Mobile: order button always in reach; hidden while the order form itself is on screen -->
  <transition name="lp-bar">
    <nav v-show="!formVisible" class="lp-orderbar" :aria-label="$t('অর্ডার')">
      <a v-if="siteData.phone" :href="`tel:${siteData.phone}`" class="lp-orderbar-icon" :aria-label="$t('কল করুন')">
        <i class="fa-solid fa-phone" aria-hidden="true"></i>
      </a>
      <button v-if="messengerPage" type="button" class="lp-orderbar-icon lp-orderbar-icon--ms" aria-label="Messenger" @click="store.openMessenger()">
        <i class="fa-brands fa-facebook-messenger" aria-hidden="true"></i>
      </button>
      <button type="button" class="lp-orderbar-cta" @click="store.goToOrder()">
        <span>{{ $t("অর্ডার করুন") }}</span>
        <b v-if="product">৳{{ bn(product.price) }}</b>
      </button>
      <button v-if="canWhatsApp" type="button" class="lp-orderbar-icon lp-orderbar-icon--wa" aria-label="WhatsApp" @click="store.openWhatsApp()">
        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
      </button>
    </nav>
  </transition>
</template>

<script setup>
import { localDigits as bn } from "../../../../Shared/i18n.js";
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const store = useHomePageStore();
const { product, canWhatsApp, messengerPage, siteData, pageLoading } = storeToRefs(store);

const formVisible = ref(false);
let observer = null;

function watchForm() {
  const form = document.getElementById('orderForm');
  if (!form || observer || !('IntersectionObserver' in window)) return;
  observer = new IntersectionObserver(([entry]) => (formVisible.value = entry.isIntersecting), { threshold: 0.08 });
  observer.observe(form);
}

onMounted(() => setTimeout(watchForm, 0));
watch(pageLoading, (loading) => !loading && setTimeout(watchForm, 0));
onBeforeUnmount(() => observer?.disconnect());

</script>
