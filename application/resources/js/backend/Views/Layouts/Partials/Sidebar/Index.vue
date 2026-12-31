<template>
  <aside id="sidebar-wrapper" class="app-sidebar" aria-label="Main navigation">
    <!-- Brand -->
    <div class="sb-brand">
      <router-link :to="{ name: 'adminDashboard' }" class="sb-brand-link" :title="brandName">
        <span class="sb-logo" :class="{ 'has-image': showLogo }">
          <img v-if="showLogo" :src="logo" alt="" @error="logoFailed = true" />
          <span v-else aria-hidden="true">{{ brandInitial }}</span>
        </span>
        <span class="sb-brand-text">
          <span class="sb-brand-name">{{ brandName }}</span>
          <span class="sb-brand-sub">Admin console</span>
        </span>
      </router-link>
      <button type="button" class="sb-close" aria-label="Close menu" @click="layout.close_mobile_sidebar()">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      </button>
    </div>

    <!-- Search -->
    <div class="sb-search">
      <i class="fa-solid fa-magnifying-glass sb-search-icon" aria-hidden="true"></i>
      <input
        ref="search"
        v-model="sidebar.state.query"
        type="search"
        class="sb-search-input"
        placeholder="Search menu…"
        aria-label="Search menu"
        autocomplete="off"
        @keydown.esc.prevent="clearSearch(true)"
      />
      <button v-if="sidebar.searching.value" type="button" class="sb-search-clear" aria-label="Clear search" @click="clearSearch(false)">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      </button>
      <kbd v-else class="sb-kbd">{{ shortcutLabel }}</kbd>
    </div>

    <!-- Navigation -->
    <nav class="sb-nav">
      <ul id="menu" class="sb-menu metismenu">
        <!-- Platform owner (main domain): never mixed with a website's menu -->
        <template v-if="is_platform">
          <side-bar-section title="Platform" mark="Control room" icon="fa-solid fa-server">
          <side-bar-single-menu
            :icon="`fa-solid fa-gauge-high`"
            :menu_title="`Dashboard`"
            :route_name="`adminDashboard`"
          />
          <side-bar-single-menu
            :icon="`fa-solid fa-store`"
            :menu_title="`Websites`"
            :route_name="`AllPlatformShop`"
          />
          <side-bar-single-menu
            :icon="`fa-solid fa-file-invoice`"
            :menu_title="`Invoices & payments`"
            :route_name="`AllPlatformInvoice`"
          />
          <side-bar-single-menu
            :icon="`fa-solid fa-box-open`"
            :menu_title="`Plans`"
            :route_name="`AllPlatformPlan`"
          />
          <side-bar-single-menu
            :icon="`fa-solid fa-globe`"
            :menu_title="`Website`"
            :route_name="`AllPlatformWebsite`"
          />
          <side-bar-single-menu
            :icon="`fa-regular fa-star`"
            :menu_title="`Customer reviews`"
            :route_name="`AllPlatformReview`"
          />
          <side-bar-single-menu
            :icon="`fa-solid fa-gear`"
            :menu_title="`Settings`"
            :route_name="`AllPlatformSettings`"
          />
          <side-bar-single-menu
            :icon="`fa-solid fa-clipboard-list`"
            :menu_title="`Audit log`"
            :route_name="`AllPlatformAuditLog`"
          />
          </side-bar-section>
        </template>

        <template v-else>
        <side-bar-section title="Overview" mark="At a glance" icon="fa-solid fa-house">

        <side-bar-single-menu
          permission="dashboard-view"
          :icon="`fa-solid fa-gauge-high`"
          :menu_title="`Dashboard`"
          :route_name="`adminDashboard`"
        />
        </side-bar-section>

        <!-- has_permission() hides what the package or the role does not open, so every package shares this menu -->
        <side-bar-section title="Real estate" mark="Listings &amp; leads" icon="fa-solid fa-building">
          <side-bar-single-menu permission="property-view" :icon="`fa-solid fa-building`" :menu_title="`Properties`" :route_name="`AllProperty`" />
          <side-bar-single-menu permission="property-type-view" :icon="`fa-solid fa-shapes`" :menu_title="`Property types`" :route_name="`AllPropertyType`" />
          <side-bar-single-menu permission="project-view" :icon="`fa-solid fa-city`" :menu_title="`Projects`" :route_name="`AllProject`" />
          <side-bar-single-menu permission="agent-view" :icon="`fa-solid fa-user-tie`" :menu_title="`Agents`" :route_name="`AllAgent`" />
          <side-bar-single-menu permission="inquiry-view" :icon="`fa-solid fa-envelope-open-text`" :menu_title="`Inquiries`" :route_name="`AllInquiry`" />
        </side-bar-section>

        <side-bar-section title="Website" mark="Pages &amp; content" icon="fa-solid fa-globe">
          <side-bar-single-menu permission="hero-section-view" :icon="`fa-solid fa-image`" :menu_title="`Hero section`" :route_name="`AllHeroSection`" />
          <side-bar-single-menu permission="benefit-card-view" :icon="`fa-solid fa-circle-check`" :menu_title="`Why choose us`" :route_name="`AllBenefitCard`" />
          <side-bar-single-menu permission="testimonial-view" :icon="`fa-solid fa-quote-left`" :menu_title="`Testimonials`" :route_name="`AllTestimonial`" />
          <side-bar-single-menu permission="f-a-q-view" :icon="`fa-solid fa-circle-question`" :menu_title="`FAQ`" :route_name="`AllFAQ`" />
          <side-bar-single-menu permission="about-page-view" :icon="`fa-solid fa-circle-info`" :menu_title="`About us`" :route_name="`AllAboutPage`" />
          <side-bar-single-menu permission="terms-and-policy-view" :icon="`fa-solid fa-file-contract`" :menu_title="`Terms and policies`" :route_name="`AllTermsAndPolicy`" />
          <side-bar-single-menu permission="custom-page-view" :icon="`fa-solid fa-file-lines`" :menu_title="`Custom pages`" :route_name="`AllCustomPage`" />
          <side-bar-single-menu permission="outlet-view" :icon="`fa-solid fa-location-dot`" :menu_title="`Offices`" :route_name="`AllOutlet`" />
          <side-bar-single-menu permission="video-gallery-view" :icon="`fa-solid fa-circle-play`" :menu_title="`Video gallery`" :route_name="`AllVideoGallery`" />
          <side-bar-drop-down-menus
            :icon="`fa-solid fa-newspaper`"
            :menu_title="`Blog`"
            :menus="[
              { route_name: `AllBlog`, title: `Posts`, icon: `fa-solid fa-file-lines`, permission: 'blog-view' },
              { route_name: `AllBlogCategory`, title: `Categories`, icon: `fa-solid fa-folder`, permission: 'blog-category-view' },
              { route_name: `AllBlogTag`, title: `Tags`, icon: `fa-solid fa-tags`, permission: 'blog-tag-view' },
              { route_name: `AllBlogWriter`, title: `Writers`, icon: `fa-solid fa-pen-nib`, permission: 'blog-writer-view' },
            ]"
          />
        </side-bar-section>
<!-- Management end -->

        <!-- SaaS: billing, custom domain -->
        <side-bar-section title="My website" mark="Plan &amp; domain" icon="fa-solid fa-globe">

        <side-bar-single-menu
          permission="billing-manage"
          :icon="`fa-regular fa-credit-card`"
          :menu_title="`বিলিং ও প্ল্যান`"
          :route_name="`SaasBilling`"
        />
        <!-- The one place that offers a bigger package; its modules are not listed one by one -->
        <side-bar-single-menu
          v-if="canUpgrade"
          :icon="`fa-solid fa-arrow-up-right-dots`"
          :menu_title="`Upgrade plan`"
          :route_name="`SaasUpgrade`"
        />
        <side-bar-single-menu
          permission="settings-edit"
          :icon="`fa-solid fa-globe`"
          :menu_title="`কাস্টম ডোমেইন`"
          :route_name="`SaasDomains`"
        />
        <side-bar-single-menu
          permission="settings-edit"
          :icon="`fa-solid fa-bullhorn`"
          :menu_title="`মার্কেটিং ও পিক্সেল`"
          :route_name="`AdminMarketing`"
        />

        </side-bar-section>
        <side-bar-section title="System" mark="Settings" icon="fa-solid fa-gears">

        <side-bar-drop-down-menus
          :icon="`fa-solid fa-users`"
          :menu_title="`UserManagement`"
          :menus="[
            { route_name: `AllUser`, title: `Users`, icon: `fa-solid fa-user`, permission: 'user-view' },
            { route_name: `AllRole`, title: `Roles & Permissions`, icon: `fa-solid fa-user-shield`, permission: 'role-view' },
          ]"
        />

        <side-bar-single-menu
          :icon="`fa-solid fa-sliders`"
          :menu_title="`Site Settings`"
          :route_name="`AdminSiteSettings`"
        />

        <side-bar-single-menu
          :icon="`fa-regular fa-circle-user`"
          :menu_title="`My Profile`"
          :route_name="`AdminProfileSettings`"
        />
        </side-bar-section>

        </template>

        <li v-if="sidebar.searching.value && !sidebar.hasResults.value" class="sb-empty">
          <i class="fa-regular fa-face-meh" aria-hidden="true"></i>
          No menu items match “{{ sidebar.state.query.trim() }}”.
        </li>
      </ul>
    </nav>

    <!-- Signed-in user -->
    <div class="sb-footer">
      <router-link :to="{ name: is_platform ? 'adminDashboard' : 'AdminProfileSettings' }" class="sb-user" :title="auth_info.name">
        <span class="sb-avatar">
          <user-avatar :src="auth_info.image" :name="auth_info.name" :size="34" />
        </span>
        <span class="sb-user-meta">
          <span class="sb-user-name">{{ auth_info.name || "Administrator" }}</span>
          <span class="sb-user-role">{{ roleName }}</span>
        </span>
      </router-link>
      <button type="button" class="sb-logout" title="Sign out" aria-label="Sign out" @click="sign_out()">
        <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
      </button>
    </div>
  </aside>
</template>

<script>
import { auth_store } from "../../../../GlobalStore/auth_store";
import { site_settings_store } from "../../../../GlobalStore/site_settings_store";
import { layout_store } from "../../../../GlobalStore/layout_store";
import { is_platform } from "../../../../utils/context.js";
import { mapActions, mapState } from "pinia";
import { provide } from "vue";
import SideBarDropDownMenus from "./SideBarDropDownMenus.vue";
import SideBarSection from "./SideBarSection.vue";
import SideBarSingleMenu from "./SideBarSingleMenu.vue";
import { SIDEBAR_KEY, createSidebarContext } from "./sidebar_context";

const isMac = /Mac|iPhone|iPad/i.test(navigator.userAgent || "");

export default {
  components: { SideBarDropDownMenus, SideBarSection, SideBarSingleMenu },

  setup() {
    // Plain (non-reactive) holder of refs, shared with every menu item.
    const sidebar = createSidebarContext();
    provide(SIDEBAR_KEY, sidebar);
    return { sidebar };
  },

  data() {
    return {
      is_platform,
      logoFailed: false,
      shortcutLabel: isMac ? "⌘K" : "Ctrl K",
    };
  },

  computed: {
    ...mapState(auth_store, {
      auth_info: "auth_info",
      role: "role",
      has_permission: "has_permission",
    }),

    layout() {
      return layout_store();
    },
    /** Basic sells one product and edits its landing page as a whole. */
    isBasic() {
      return this.auth_info?.package?.key === "basic";
    },
    isPro() {
      return this.auth_info?.package?.key === "pro";
    },
    canUpgrade() {
      const pkg = this.auth_info?.package;
      return Boolean(pkg && !pkg.preview && pkg.key !== pkg.all?.at(-1)?.key && this.has_permission("billing-manage"));
    },
    brandName() {
      if (is_platform) return document.querySelector('meta[name="platform-name"]')?.content || "Platform";
      return this.get_setting_value("site_name") || "Admin Panel";
    },
    brandInitial() {
      return (this.brandName.trim()[0] || "A").toUpperCase();
    },
    logo() {
      return this.get_setting_value("image") || "";
    },
    showLogo() {
      return Boolean(this.logo) && !this.logoFailed;
    },
    roleName() {
      return this.role?.name || this.auth_info?.role?.name || this.auth_info?.role_name || "Administrator";
    },
  },

  watch: {
    $route() {
      this.clearSearch(false);
      this.layout.close_mobile_sidebar();
      // Let the collapsed rail fold back after a click (focus would keep it open).
      if (this.layout.sidebar_collapsed && this.$el?.contains(document.activeElement)) {
        document.activeElement.blur();
      }
    },
    logo() {
      this.logoFailed = false;
    },
    "layout.search_request"() {
      this.focusSearch();
    },
  },

  mounted() {
    document.addEventListener("keydown", this.onShortcut);
  },

  beforeUnmount() {
    document.removeEventListener("keydown", this.onShortcut);
  },

  methods: {
    ...mapActions(site_settings_store, { get_setting_value: "get_setting_value" }),
    ...mapActions(auth_store, { sign_out: "sign_out" }),

    /** The website and this panel show the newest data at once */
    async clearCache() {
      if (!(await window.s_confirm("Clear the cache of your website?", "Yes, clear it", "question"))) return;
      try {
        await window.axios.post("saas/clear-cache");
        window.s_alert("The cache is empty. The website shows the newest data now.");
      } catch {
        window.s_alert("Something went wrong. Please try again.", "error");
      }
    },

    clearSearch(blur) {
      this.sidebar.state.query = "";
      if (blur) this.$refs.search?.blur();
    },

    focusSearch() {
      if (this.layout.is_mobile) this.layout.open_mobile_sidebar();
      this.$nextTick(() => {
        this.$refs.search?.focus();
        this.$refs.search?.select();
      });
    },

    onShortcut(event) {
      const key = event.key?.toLowerCase();
      const typing = /^(input|textarea|select)$/i.test(event.target?.tagName || "") || event.target?.isContentEditable;
      if ((event.metaKey || event.ctrlKey) && key === "k") {
        event.preventDefault();
        this.focusSearch();
      } else if (key === "/" && !typing) {
        event.preventDefault();
        this.focusSearch();
      }
    },
  },
};
</script>
