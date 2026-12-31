<template>
  <div class="modal-overlay" :class="{ open: modalOpen }">
    <div class="modal">
      <div class="modal-head">
        <h3>{{ $t("📋 অর্ডার কনফার্ম করুন") }}</h3>
        <button class="close-btn" @click="store.closeModal()">✕</button>
      </div>

      <!-- Success screen -->
      <div class="modal-body" v-if="orderSuccess">
        <div class="success-screen">
          <div class="tick">🎉</div>
          <h3>{{ $t("অর্ডার সফল হয়েছে!") }}</h3>
          <p>
            {{ $t("আপনার অর্ডার পেয়েছি।") }}<br>
            {{ $t("৩০-৪৫ মিনিটের মধ্যে পৌঁছে যাবে।") }}<br><br>
            <strong>{{ $t("ধন্যবাদ,") }} {{ modal.name }} {{ $t("ভাই/আপু!") }}</strong><br><br>
            {{ $t("যোগাযোগের জন্য: 📞") }} {{ siteData.phone }}
          </p>
        </div>
      </div>

      <!-- Order form -->
      <div class="modal-body" v-else>
        <div class="order-summary">
          <div v-for="item in cartItems" :key="item.cartKey" class="order-line">
            <span>
              {{ item.emoji }} {{ item.name }}
              <small v-if="item.selectedAttributes">({{ Object.entries(item.selectedAttributes).map(([name, value]) => `${name}: ${value}`).join(', ') }})</small>
              ×{{ item.quantity }}
            </span>
            <strong>৳{{ item.price * item.quantity }}</strong>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="req-star">{{ $t("আপনার নাম *").replace(/\s*\*$/, "") }}</label>
            <input type="text" v-model="modal.name" :placeholder="$t('পূর্ণ নাম')" />
          </div>
          <div class="form-group">
            <label class="req-star">{{ $t("মোবাইল নম্বর *").replace(/\s*\*$/, "") }}</label>
            <input type="tel" v-model="modal.phone" placeholder="01XXXXXXXXX" />
          </div>
        </div>
        <div class="form-group">
          <label class="req-star">{{ $t("ডেলিভারি ঠিকানা *").replace(/\s*\*$/, "") }}</label>
          <textarea v-model="modal.address" :placeholder="$t('বাসার ঠিকানা, এলাকা, রোড নম্বর…')"></textarea>
        </div>
        <div class="form-group">
          <label>{{ $t("শিপিং") }}</label>
          <select v-model="modal.shipping">
            <option
              v-for="(opt, index) in shippingOptions"
              :key="`${opt.label}-${opt.value}-${index}`"
              :value="opt.value"
            >
              {{ opt.label }}
            </option>
          </select>
        </div>
        <div class="form-group">
          <label>{{ $t("বিশেষ নির্দেশনা (ঐচ্ছিক)") }}</label>
          <input type="text" v-model="modal.note" placeholder="" />
        </div>
        <div class="grand-total-bar">
          <span>{{ $t("মোট পরিমাণ") }}</span>
          <span>৳{{ cartTotal + Number(modal.shipping) }}</span>
        </div>
        <button class="place-btn" @click="store.placeOrder()" :disabled="orderSubmitting">
          {{ orderSubmitting ? $t('⏳ অপেক্ষা করুন…') : $t('✅ অর্ডার দিন') }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const store = useHomePageStore();
const { modalOpen, orderSuccess, modal, cartItems, cartTotal, shippingOptions, orderSubmitting, siteData } = storeToRefs(store);
</script>
