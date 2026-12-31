<template>
  <li
    v-show="visible"
    class="sb-item sb-group"
    :class="{ 'sb-headed': heading, 'is-open': isOpen, 'has-active': hasActiveChild, 'mm-active': hasActiveChild }"
  >
    <span v-if="mark" v-show="!query" class="sb-mark" aria-hidden="true">{{ mark }}</span>
    <button
      type="button"
      class="sb-link has-arrow"
      :aria-expanded="isOpen ? 'true' : 'false'"
      :aria-controls="`${uid}-menu`"
      :title="label"
      @click="toggle"
    >
      <span class="sb-icon parent-icon">
        <i v-if="icon" :class="icon" aria-hidden="true"></i>
        <img v-else-if="icon_image" :src="icon_image" alt="" />
        <i v-else class="fa-regular fa-folder" aria-hidden="true"></i>
      </span>
      <span class="sb-label menu-title">{{ label }}</span>
      <i class="fa-solid fa-chevron-right sb-chevron" aria-hidden="true"></i>
    </button>

    <div class="sb-collapse" :class="{ 'is-open': isOpen }">
      <ul :id="`${uid}-menu`" class="sb-submenu">
        <li
          v-for="menu in shownChildren"
          :key="menu.route_name || menu.title"
          class="sb-subitem"
          :class="{ 'is-active': isActiveRoute(menu), active: isActiveRoute(menu) }"
        >
          <!-- a group within the group -->
          <template v-if="menu.menus">
            <button
              type="button"
              class="sb-sublink sb-subgroup"
              :class="{ 'is-open': isSubOpen(menu) }"
              :tabindex="isOpen ? undefined : -1"
              :aria-expanded="isSubOpen(menu) ? 'true' : 'false'"
              @click="openSub = isSubOpen(menu) ? null : menu.title"
            >
              <i v-if="menu.icon" :class="[menu.icon, 'sb-subicon']" aria-hidden="true"></i><span class="sb-label">{{ childLabel(menu) }}</span>
              <i class="fa-solid fa-chevron-right sb-chevron" aria-hidden="true"></i>
            </button>
            <div class="sb-collapse" :class="{ 'is-open': isSubOpen(menu) }">
              <ul class="sb-submenu">
                <li v-for="page in menu.menus" :key="page.route_name" class="sb-subitem" :class="{ 'is-active': isActiveRoute(page), active: isActiveRoute(page) }">
                  <router-link :to="{ name: page.route_name }" class="sb-sublink" :tabindex="isOpen && isSubOpen(menu) ? undefined : -1" :aria-current="isActiveRoute(page) ? 'page' : undefined">
                    <i v-if="page.icon" :class="[page.icon, 'sb-subicon']" aria-hidden="true"></i><span class="sb-label">{{ childLabel(page) }}</span>
                  </router-link>
                </li>
              </ul>
            </div>
          </template>
          <router-link
            v-else-if="routeExists(menu)"
            :to="menu.route ? menu.route : { name: menu.route_name }"
            class="sb-sublink"
            :tabindex="isOpen ? undefined : -1"
            :aria-current="isActiveRoute(menu) ? 'page' : undefined"
          >
            <i v-if="menu.icon" :class="[menu.icon, 'sb-subicon']" aria-hidden="true"></i><span class="sb-label">{{ childLabel(menu) }}</span>
            <span v-if="menu.badge !== undefined && menu.badge !== null" class="sb-badge">{{ menu.badge }}</span>
          </router-link>
          <span v-else class="sb-sublink is-disabled" :title="`Route '${menu.route_name}' is not registered`">
            <i v-if="menu.icon" :class="[menu.icon, 'sb-subicon']" aria-hidden="true"></i><span class="sb-label">{{ childLabel(menu) }}</span>
          </span>
        </li>
      </ul>
    </div>
  </li>
</template>

<script>
import { auth_store } from "../../../../GlobalStore/auth_store";
import { mapState } from "pinia";
import {
  SIDEBAR_KEY,
  page_name,
  isRouteFamilyActive,
  matchesQuery,
  nextMenuId,
} from "./sidebar_context";

/**
 * Collapsible sidebar group. Props are part of the module generator contract
 * (Modules/Commands/ModelingDirectory.php): keep `menu_title`, `menus`, `icon`.
 * menus: [{ route_name, title, icon?, permission?, route?, badge? }], or { title, menus: [...] } for a group within the group
 */
export default {
  props: {
    menu_title: { type: String, default: "" },
    menus: { type: Array, default: () => [] },
    icon_image: { type: String, default: "" },
    icon: { type: String, default: "" },
    /** Looks like a section title that folds its own pages: for a section with just this one group */
    heading: Boolean,
    /** The pale word above a heading */
    mark: { type: String, default: "" },
  },
  inject: {
    sidebar: { from: SIDEBAR_KEY, default: null },
  },
  data: () => ({
    uid: nextMenuId(),
    localOpen: false,
    openSub: null,
  }),
  computed: {
    ...mapState(auth_store, { has_permission: "has_permission", auth_info: "auth_info" }),

    label() {
      return this.heading ? this.menu_title : page_name(this.menu_title);
    },
    query() {
      return this.sidebar ? this.sidebar.query.value : "";
    },
    /** Only what this package and role can open: a bigger package's modules are not listed (see "Upgrade plan") */
    permittedChildren() {
      const allowed = (menu) => (!menu.only || menu.only === this.auth_info?.package?.key) && (!menu.permission || this.has_permission(menu.permission));
      return this.menus.map((menu) => (menu.menus ? { ...menu, menus: menu.menus.filter(allowed) } : menu)).filter((menu) => (menu.menus ? menu.menus.length : allowed(menu)));
    },
    groupMatches() {
      return matchesQuery(this.menu_title, this.query);
    },
    shownChildren() {
      if (!this.query || this.groupMatches) return this.permittedChildren;
      return this.permittedChildren
        .map((menu) => (menu.menus && !matchesQuery(menu.title, this.query) ? { ...menu, menus: menu.menus.filter((page) => matchesQuery(page.title, this.query)) } : menu))
        .filter((menu) => (menu.menus ? menu.menus.length : matchesQuery(menu.title, this.query)));
    },
    visible() {
      return this.permittedChildren.length > 0 && this.shownChildren.length > 0;
    },
    hasActiveChild() {
      return this.permittedChildren.some((menu) => this.isActiveRoute(menu) || this.hasActivePage(menu));
    },
    isOpen() {
      if (this.query) return this.visible;
      if (!this.sidebar) return this.localOpen;
      return this.sidebar.state.openGroup === this.uid;
    },
  },
  watch: {
    visible: {
      immediate: true,
      handler(value) {
        this.sidebar?.report(this.uid, value);
      },
    },
    "$route.name": {
      immediate: true,
      handler() {
        if (this.hasActiveChild) {
          this.setOpen(true);
          this.openSub = this.permittedChildren.find((menu) => this.hasActivePage(menu))?.title ?? this.openSub;
          this.sidebar?.reveal?.();
        }
      },
    },
  },
  beforeUnmount() {
    this.sidebar?.forget(this.uid);
  },
  methods: {
    toggle() {
      this.setOpen(!this.isOpen);
    },
    setOpen(open) {
      if (!this.sidebar) {
        this.localOpen = open;
        return;
      }
      if (open) this.sidebar.state.openGroup = this.uid;
      else if (this.sidebar.state.openGroup === this.uid) this.sidebar.state.openGroup = null;
    },
    hasActivePage(menu) {
      return Boolean(menu.menus?.some((page) => this.isActiveRoute(page)));
    },
    isSubOpen(menu) {
      return Boolean(this.query) || this.openSub === menu.title;
    },
    childLabel(menu) {
      return page_name(menu.title);
    },
    routeName(menu) {
      if (menu?.route?.name) return menu.route.name;
      return menu?.route_name || "";
    },
    routeExists(menu) {
      if (menu?.route && !menu.route.name) return true;
      const name = this.routeName(menu);
      return Boolean(name) && this.$router.hasRoute(name);
    },
    isActiveRoute(menu) {
      const params = menu.route?.params || {};
      return isRouteFamilyActive(this.$route.name, this.routeName(menu)) && Object.keys(params).every((key) => this.$route.params[key] === params[key]);
    },
  },
};
</script>
