<template>
  <header class="app-topbar">
    <div class="tb-left">
      <button
        type="button"
        class="tb-icon-btn"
        :aria-label="toggleLabel"
        :title="toggleLabel"
        @click="layout.toggle_sidebar()"
      >
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
      </button>
      <breadcrumbs />
    </div>

    <!-- the counter of the website: the button used most, so it stands out -->
    <router-link v-if="!is_platform && has_permission('pos-view')" :to="{ name: 'Pos' }" class="tb-pos" title="Open the POS" aria-label="POS">
      <i class="fa-solid fa-cash-register" aria-hidden="true"></i><span translate="no">POS</span>
    </router-link>

    <div class="tb-right">
      <admin-switch v-if="is_platform" />
      <language-switch />

      <!-- Package preview: local development only (PACKAGE_SWITCHER=true), see config/packages.php -->
      <label
        v-if="package_info && package_info.switcher && !is_framed"
        class="tb-package"
        :data-package="package_info.key"
        title="Preview the admin panel as this package (development only)"
      >
        <span class="tb-package-dev">DEV</span>
        <span class="tb-package-dot" aria-hidden="true"></span>
        <select :value="package_info.preview || ''" aria-label="Package preview" @change="switch_package($event.target.value)">
          <option value="">Website plan{{ package_info.preview ? "" : ` (${package_info.label})` }}</option>
          <option v-for="item in package_info.all" :key="item.key" :value="item.key">{{ item.label }}</option>
        </select>
      </label>

      <a
        href="/"
        target="_blank"
        rel="noopener"
        class="tb-icon-btn tb-hide-sm"
        title="Visit website"
        aria-label="Visit website"
      >
        <i class="fa-solid fa-earth-asia" aria-hidden="true"></i>
      </a>

      <button
        type="button"
        class="tb-icon-btn"
        :title="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
        :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
        @click="toggleTheme()"
      >
        <i :key="isDark ? 'sun' : 'moon'" class="tb-theme-icon fa-solid" :class="isDark ? 'fa-sun' : 'fa-moon'" aria-hidden="true"></i>
      </button>

      <button
        type="button"
        class="tb-icon-btn tb-hide-sm"
        title="Customize appearance"
        aria-label="Customize appearance"
        @click="layout.open_customizer()"
      >
        <i class="fa-solid fa-palette" aria-hidden="true"></i>
      </button>

      <!-- Notifications -->
      <ui-dropdown align="end" :width="340">
        <template #trigger="{ open }">
          <button
            type="button"
            class="tb-icon-btn"
            :class="{ 'is-active': open }"
            title="Notifications"
            :aria-label="unread_count ? `Notifications (${unread_count} unread)` : 'Notifications'"
          >
            <i class="fa-regular fa-bell" aria-hidden="true"></i>
            <span v-if="unread_count" class="tb-count" translate="no">{{ unread_count > 99 ? "99+" : unread_count }}</span>
          </button>
        </template>

        <div class="tb-menu-head">
          <span class="tb-menu-title">Notifications</span>
          <button
            v-if="unread_count"
            type="button"
            class="btn btn-link btn-xs"
            data-keep-open
            @click="mark_all_notifications_read()"
          >
            Mark all as read
          </button>
        </div>
        <div v-if="notifications.length" class="tb-notices">
          <component
            :is="item.link ? 'a' : 'div'"
            v-for="item in notifications"
            :key="item.id"
            :href="item.link || undefined"
            class="tb-notice"
            :class="{ 'is-unread': !item.read }"
            @click="mark_notification_read(item.id)"
          >
            <span class="tb-notice-icon"><i :class="item.icon" aria-hidden="true"></i></span>
            <span class="min-w-0">
              <span class="tb-notice-title d-block">{{ item.title }}</span>
              <span v-if="item.meta" class="tb-notice-meta d-block" translate="no">{{ item.meta }}</span>
              <span class="tb-notice-meta" translate="no">{{ when(item.at) }}</span>
            </span>
          </component>
        </div>
        <div v-else class="tb-notice-empty">
          <i class="fa-solid fa-check" aria-hidden="true"></i>
          You're all caught up.<br />New activity will show up here.
        </div>
        <button v-if="desktop_alerts === 'default'" type="button" class="btn btn-light btn-sm w-100 mt-2" data-keep-open @click="ask_desktop_alerts()">
          <i class="fa-regular fa-bell" aria-hidden="true"></i> <span>Turn on desktop alerts</span>
        </button>
        <p v-else-if="desktop_alerts === 'denied'" class="tb-notice-meta px-2 pt-2 mb-0">Desktop alerts are blocked in this browser. Allow notifications for this site to get them.</p>
      </ui-dropdown>

      <span class="tb-divider" aria-hidden="true"></span>

      <!-- Account -->
      <ui-dropdown align="end" :width="260">
        <template #trigger="{ open }">
          <button type="button" class="tb-profile" :class="{ 'is-active': open }" aria-label="Account menu">
            <user-avatar :src="auth_info.image" :name="auth_info.name" :size="34" />
            <span class="tb-profile-meta">
              <span class="tb-profile-name">{{ auth_info.name || "Administrator" }}</span>
              <span class="tb-profile-role">{{ roleName }}</span>
            </span>
            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
          </button>
        </template>

        <div class="tb-menu-user">
          <user-avatar :src="auth_info.image" :name="auth_info.name" :size="40" />
          <div class="min-w-0">
            <div class="tb-menu-user-name">{{ auth_info.name || "Administrator" }}</div>
            <div class="tb-menu-user-mail">{{ auth_info.email }}</div>
          </div>
        </div>
        <router-link v-if="!is_platform" class="dropdown-item" :to="{ name: 'AdminProfileSettings' }">
          <i class="fa-regular fa-user" aria-hidden="true"></i> My profile
        </router-link>
        <router-link v-if="!is_platform" class="dropdown-item" :to="{ name: 'AdminSiteSettings' }">
          <i class="fa-solid fa-sliders" aria-hidden="true"></i> Site settings
        </router-link>
        <button type="button" class="dropdown-item" @click="layout.open_customizer()">
          <i class="fa-solid fa-palette" aria-hidden="true"></i> Appearance
        </button>
        <a class="dropdown-item" href="/" target="_blank" rel="noopener">
          <i class="fa-solid fa-globe" aria-hidden="true"></i> Visit website
        </a>
        <div class="dropdown-divider"></div>
        <button type="button" class="dropdown-item is-danger" @click="sign_out()">
          <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Sign out
        </button>
      </ui-dropdown>
    </div>
  </header>
</template>

<script>
import { mapActions, mapState } from "pinia";
import { auth_store, PACKAGE_PREVIEW_KEY } from "../../../../GlobalStore/auth_store";
import { global_store } from "../../../../GlobalStore/global_store";
import { layout_store } from "../../../../GlobalStore/layout_store";
import { isDark, toggleTheme } from "../../../../utils/theme";
import { is_framed, is_platform } from "../../../../utils/context.js";
import { locale } from "../../../../plugins/i18n/index.js";
import Breadcrumbs from "./Breadcrumbs.vue";
import AdminSwitch from "./AdminSwitch.vue";
import LanguageSwitch from "../../../../GlobalComponents/UI/LanguageSwitch.vue";

export default {
  components: { Breadcrumbs, AdminSwitch, LanguageSwitch },

  data: () => ({
    is_platform,
    is_framed,
  }),

  computed: {
    ...mapState(auth_store, { auth_info: "auth_info", role: "role", package_info: "package_info", has_permission: "has_permission" }),
    ...mapState(global_store, { notifications: "notifications", unread_count: "unread_count", desktop_alerts: "desktop_alerts" }),

    layout() {
      return layout_store();
    },
    isDark() {
      return isDark.value;
    },
    roleName() {
      return this.role?.name || this.auth_info?.role?.name || this.auth_info?.role_name || "Administrator";
    },
    toggleLabel() {
      if (this.layout.is_mobile) return "Open menu";
      return this.layout.sidebar_collapsed ? "Expand sidebar" : "Collapse sidebar";
    },
  },

  watch: {
    // Thin colored line at the top of the page while previewing a package
    package_info: {
      immediate: true,
      handler(info) {
        const root = document.documentElement;
        if (info && info.preview) root.setAttribute("data-package-preview", info.key);
        else root.removeAttribute("data-package-preview");
      },
    },
  },

  created() {
    if (is_platform || auth_store().has_permission("inquiry-view")) this.start_notifications();
  },

  methods: {
    toggleTheme,
    when: (at) => new Date(at).toLocaleString(locale.value === "bn" ? "bn-BD" : "en-GB", { day: "numeric", month: "short", hour: "numeric", minute: "2-digit" }),

    /** Reload so menus, routes, dashboard and API all switch to the new package together. */
    switch_package(key) {
      if (key) localStorage.setItem(PACKAGE_PREVIEW_KEY, key);
      else localStorage.removeItem(PACKAGE_PREVIEW_KEY); // back to the website's own plan
      window.location.reload();
    },
    ...mapActions(auth_store, { sign_out: "sign_out" }),
    ...mapActions(global_store, {
      mark_notification_read: "mark_notification_read",
      mark_all_notifications_read: "mark_all_notifications_read",
      start_notifications: "start_notifications",
      ask_desktop_alerts: "ask_desktop_alerts",
    }),
  },
};
</script>
