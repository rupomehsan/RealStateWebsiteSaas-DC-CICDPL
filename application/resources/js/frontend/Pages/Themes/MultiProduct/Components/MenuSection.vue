<template>
  <div class="menu-section">
    <div class="container">

      <!-- Skeleton while loading -->

      <div class="menu-grid" v-if="productsLoading">
        <div v-for="n in 6" :key="n" class="food-card sk-card">
          <div class="food-card-img sk-img"></div>
          <div class="food-card-body">
            <div class="sk-line sk-w70"></div>
            <div class="sk-line sk-w100 sk-mt6"></div>
            <div class="sk-line sk-w40 sk-mt10"></div>
          </div>
        </div>
      </div>

      <!-- Actual menu grid -->
      <div class="menu-grid" v-else>
        <div v-if="filteredMenu.length === 0" class="no-products">
          <p>{{ store.menu.length ? $t("এই ক্যাটাগরিতে কোনো পণ্য পাওয়া যায়নি।") : $t("শীঘ্রই নতুন পণ্য আসছে") }}</p>
        </div>
        <div v-for="item in visibleItems" :key="item.id" class="food-card">
          <div
            class="food-card-img"
            :style="{ background: item.bg }"
            :class="{ 'is-zoomable': item.image }"
            @click="item.image && openLightbox(item)"
          >
            <img v-if="item.image" :src="item.image" :alt="item.name" class="food-img-cover" />
            <span v-else class="food-emoji">{{ item.emoji }}</span>
            <span v-if="discount(item)" class="food-off">−{{ bn(discount(item)) }}%</span>
          </div>
          <div class="food-card-body">
            <div v-if="item.category" class="food-category">{{ item.category }}</div>
            <div class="food-name" @click="openLightbox(item)">{{ item.name }}</div>
            <div class="food-desc">{{ item.desc }}</div>
            <!-- Sizes, colours … are chosen in the window that opens; the card only says that there is a choice -->
            <div v-if="item.attributeGroups?.length" class="food-options">{{ item.attributeGroups.map((g) => g.name).join(" · ") }}</div>
            <div class="food-footer">
              <div class="food-price-wrap">
                <span v-if="item.oldPrice" class="food-old-price">৳{{ item.oldPrice }}</span>
                <span class="food-price">৳{{ item.price }}</span>
              </div>
              <button v-if="!store.productQuantity(item.id)" class="add-btn" @click="openLightbox(item)" :title="$t('বিকল্প বেছে নিন')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round">
                  <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
              </button>
              <div v-else class="item-counter">
                <button class="counter-btn counter-btn--minus" @click="store.removeOneByProduct(item.id)">−</button>
                <span class="counter-num">{{ store.productQuantity(item.id) }}</span>
                <button class="counter-btn counter-btn--plus" @click="openLightbox(item)">+</button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination Controls -->
      <div v-if="!productsLoading && filteredMenu.length > 10" class="menu-pagination" ref="paginationRef">

        <!-- Progress bar -->
        <div class="mpag-track">
          <div class="mpag-fill" :style="{ width: progressPercent + '%' }"></div>
        </div>
        <p class="mpag-label">
          <strong>{{ Math.min(visibleCount, filteredMenu.length) }}</strong> / {{ filteredMenu.length }} {{ $t("টি পণ্য দেখাচ্ছে") }}
        </p>

        <!-- Buttons -->
        <div class="mpag-actions">
          <button v-if="visibleCount > 10" class="mpag-btn mpag-btn--less" @click="showLess">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="18 15 12 9 6 15"/>
            </svg>
            {{ $t("কম দেখুন") }}
          </button>
          <button v-if="visibleCount < filteredMenu.length" class="mpag-btn mpag-btn--more" @click="visibleCount += 10">
            {{ $t("আরো দেখুন") }}
            <span class="mpag-badge">+{{ Math.min(10, filteredMenu.length - visibleCount) }}</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="6 9 12 15 18 9"/>
            </svg>
          </button>
        </div>

      </div>
    </div>

    <!-- Image Lightbox -->
    <div class="lightbox-overlay" :class="{ open: lightboxItem }" @click="closeLightbox">
      <button class="lightbox-close" @click="closeLightbox" :aria-label="$t('বন্ধ করুন')">✕</button>
      <div class="lightbox-content" @click.stop>
        <div class="lightbox-gallery">
          <div v-if="lightboxItem?.isFeatured" class="lightbox-featured">{{ $t("বিশেষ পণ্য") }}</div>
          <div class="lightbox-main">
            <button
              v-if="lightboxImages.length > 1"
              type="button"
              class="lightbox-nav lightbox-nav--prev"
              @click="previousLightboxImage"
              aria-label="Previous image"
            >‹</button>
            <img
              v-if="lightboxItem"
              :src="lightboxImage"
              :alt="lightboxItem.name"
              class="lightbox-img"
            />
            <button
              v-if="lightboxImages.length > 1"
              type="button"
              class="lightbox-nav lightbox-nav--next"
              @click="nextLightboxImage"
              aria-label="Next image"
            >›</button>
          </div>
          <div v-if="lightboxImages.length > 1" class="lightbox-thumbnails">
            <button
              v-for="(image, index) in lightboxImages"
              :key="`${image}-${index}`"
              type="button"
              class="lightbox-thumbnail"
              :class="{ active: lightboxIndex === index }"
              @click="lightboxIndex = index"
            >
              <img :src="image" :alt="`${lightboxItem?.name} image ${index + 1}`" />
            </button>
          </div>
        </div>

        <div v-if="lightboxItem" class="lightbox-details">
          <div v-if="lightboxItem.category" class="lightbox-category">{{ lightboxItem.category }}</div>
          <h2 class="lightbox-title">{{ lightboxItem.name }}</h2>

          <div class="lightbox-price-row">
            <div>
              <span v-if="lightboxItem.oldPrice" class="lightbox-old-price">৳{{ lightboxItem.oldPrice }}</span>
              <span class="lightbox-price">৳{{ lightboxItem.price }}</span>
            </div>
            <span v-if="lightboxItem.quantity > 0" class="lightbox-stock lightbox-stock--available">
              {{ $t("স্টকে আছে") }} ({{ bn(lightboxItem.quantity) }})
            </span>
            <span v-else class="lightbox-stock">{{ $t("স্টকে নেই") }}</span>
          </div>

          <div v-if="lightboxItem.attributeGroups?.length" class="lightbox-attributes">
            <div
              v-for="group in lightboxItem.attributeGroups"
              :key="group.name"
              class="lightbox-attribute-group"
            >
              <span class="lightbox-attribute-label">{{ group.name }}</span>
              <span class="lightbox-attribute-options">
                <button
                  v-for="option in group.options"
                  :key="option.value"
                  type="button"
                  class="lightbox-attribute-chip"
                  :class="{ active: selectedAttributes[group.name] === option.value }"
                  @click="selectedAttributes = { ...selectedAttributes, [group.name]: option.value }"
                >
                  <span
                    v-if="option.colorCode"
                    class="attribute-color"
                    :style="{ backgroundColor: option.colorCode }"
                  ></span>
                  {{ option.value }}
                </button>
              </span>
            </div>
          </div>

          <div v-if="lightboxItem.descriptionHtml" class="lightbox-description">
            <h3>{{ $t("পণ্যের বিবরণ") }}</h3>
          <div class="lightbox-rich-text" v-html="lightboxItem.descriptionHtml"></div>
          </div>

          <div v-if="lightboxItem.sku" class="lightbox-sku">
            <span>SKU</span>
            <strong>{{ lightboxItem.sku }}</strong>
          </div>

          <div class="lightbox-cart-actions">
            <button class="lightbox-add-btn" @click="addProductWithAttributes">
              + {{ $t("কার্টে যোগ করুন") }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { localDigits as bn, t } from "../../../../Shared/i18n.js";
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useHomePageStore } from '../Store/index';

const store = useHomePageStore();
const { productsLoading, filteredMenu } = storeToRefs(store);

const visibleCount  = ref(10);
const paginationRef = ref(null);
const lightboxItem  = ref(null);
const lightboxIndex = ref(0);
const selectedAttributes = ref({});

const lightboxImages = computed(() =>
  Array.isArray(lightboxItem.value?.images) && lightboxItem.value.images.length
    ? lightboxItem.value.images
    : (lightboxItem.value?.image ? [lightboxItem.value.image] : [])
);
const lightboxImage = computed(() => lightboxImages.value[lightboxIndex.value] || '');

/** Whole per cent off the old price, 0 when there is none */
function discount(item) {
  const old = Number(item.oldPrice), now = Number(item.price);
  return old > now && now > 0 ? Math.round(((old - now) / old) * 100) : 0;
}
function openLightbox(item) {
  lightboxItem.value = item;
  lightboxIndex.value = 0;
  selectedAttributes.value = {};
}
function closeLightbox() {
  lightboxItem.value = null;
  lightboxIndex.value = 0;
  selectedAttributes.value = {};
}
function addProductWithAttributes() {
  if (!lightboxItem.value) return;

  const requiredGroups = lightboxItem.value.attributeGroups || [];
  const missing = requiredGroups.find(
    (group) => !selectedAttributes.value[group.name]
  );
  if (missing) {
    store.showToast('❌ ' + t('{name} নির্বাচন করুন', { name: missing.name }));
    return;
  }

  store.addOne(lightboxItem.value.id, selectedAttributes.value);
  closeLightbox();
}
function nextLightboxImage() {
  if (lightboxImages.value.length > 1) {
    lightboxIndex.value = (lightboxIndex.value + 1) % lightboxImages.value.length;
  }
}
function previousLightboxImage() {
  if (lightboxImages.value.length > 1) {
    lightboxIndex.value = (lightboxIndex.value - 1 + lightboxImages.value.length) % lightboxImages.value.length;
  }
}
function handleLightboxKey(event) {
  if (!lightboxItem.value) return;
  if (event.key === 'Escape') closeLightbox();
  if (event.key === 'ArrowRight') nextLightboxImage();
  if (event.key === 'ArrowLeft') previousLightboxImage();
}

/** The page behind stays still while the window is open (and does not jump when its scrollbar goes) */
function lockPage(on) {
  const root = document.documentElement;
  const bar = window.innerWidth - root.clientWidth;
  root.classList.toggle('lightbox-lock', on);
  document.body.style.paddingRight = on && bar > 0 ? `${bar}px` : '';
}
watch(() => Boolean(lightboxItem.value), lockPage);

onMounted(() => window.addEventListener('keydown', handleLightboxKey));
onUnmounted(() => {
  window.removeEventListener('keydown', handleLightboxKey);
  lockPage(false);
});

const visibleItems    = computed(() => filteredMenu.value.slice(0, visibleCount.value));
const progressPercent = computed(() =>
  filteredMenu.value.length
    ? Math.min((visibleCount.value / filteredMenu.value.length) * 100, 100)
    : 0
);

function showLess() {
  visibleCount.value = 10;
  // scroll back to the top of the menu section smoothly
  const section = paginationRef.value?.closest?.('.menu-section');
  if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

watch(filteredMenu, () => { visibleCount.value = 10; });
</script>
