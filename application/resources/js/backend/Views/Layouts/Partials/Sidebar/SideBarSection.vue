<template>
  <li v-show="shown" class="sb-part" :class="{ 'is-open': open }">
    <span v-if="mark" v-show="!sidebar.searching.value" class="sb-mark" aria-hidden="true">{{ mark }}</span>
    <button v-show="!sidebar.searching.value" type="button" class="sb-section sb-fold" :aria-expanded="open ? 'true' : 'false'" :aria-controls="id" @click="toggle">
      <i v-if="icon" :class="[icon, 'sb-fold-icon']" aria-hidden="true"></i><span>{{ title }}</span>
      <i class="fa-solid fa-chevron-right sb-chevron" aria-hidden="true"></i>
    </button>
    <div class="sb-collapse" :class="{ 'is-open': open }" :inert="open ? null : ''">
      <ul :id="id" class="sb-menu"><slot /></ul>
    </div>
  </li>
</template>

<script>
import { computed, inject, provide, reactive, ref } from "vue";
import { SIDEBAR_KEY, nextMenuId } from "./sidebar_context";

const KEY = "sidebar_sections";
const saved = () => {
  try {
    return JSON.parse(localStorage.getItem(KEY)) || {};
  } catch {
    return {};
  }
};

/**
 * A titled part of the sidebar that folds. It is remembered per browser, opens by itself for the page one is on and while
 * searching, and disappears when this user or package has nothing in it.
 */
export default {
  props: { title: { type: String, required: true }, icon: { type: String, default: "" }, mark: { type: String, default: "" }, folded: Boolean },
  setup(props) {
    const sidebar = inject(SIDEBAR_KEY);
    const inside = reactive({});
    const wanted = ref(saved()[props.title] ?? !props.folded);

    // the entries inside talk to this part, which passes it on
    provide(SIDEBAR_KEY, {
      ...sidebar,
      report(uid, visible) {
        inside[uid] = Boolean(visible);
        sidebar.report(uid, visible);
      },
      forget(uid) {
        delete inside[uid];
        sidebar.forget(uid);
      },
      reveal: () => (wanted.value = true),
    });

    return {
      sidebar,
      id: nextMenuId(),
      shown: computed(() => Object.values(inside).some(Boolean)),
      open: computed(() => sidebar.searching.value || wanted.value),
      toggle() {
        wanted.value = !wanted.value;
        try {
          localStorage.setItem(KEY, JSON.stringify({ ...saved(), [props.title]: wanted.value }));
        } catch {
          /* private mode */
        }
      },
    };
  },
};
</script>
