import { defineStore } from "pinia";
import axios from "axios";
import platform_api from "../Views/Management/Platform/api.js";
import { is_framed, is_platform } from "../utils/context.js";
import { locale } from "../plugins/i18n/index.js";

/**
 * The topbar bell. The list comes from the server; new ones arrive live over Pusher.
 * Without Pusher (not set up, or blocked by the network) the list is read again every minute.
 */
const KINDS = {
  "shop.created": { title: "New customer website", bn: "নতুন ওয়েবসাইট তৈরি হয়েছে", icon: "fa-solid fa-store", path: "/shop/details/" },
  "crm.followup": { title: "Call today", bn: "আজ ফোন করার কথা", icon: "fa-solid fa-phone", path: "/crm/" },
  "crm.message": { title: "New message from the website", bn: "ওয়েবসাইট থেকে নতুন মেসেজ", icon: "fa-regular fa-envelope", path: "/crm/" },
  "estate.inquiry": { title: "New inquiry from the website", bn: "ওয়েবসাইট থেকে নতুন ইনকোয়ারি", icon: "fa-regular fa-envelope", path: "/inquiry/details/" },
  "order.placed": { title: "New order received", bn: "নতুন অর্ডার এসেছে", icon: "fa-solid fa-receipt", path: "/order/details/" },
};
const api = is_platform ? platform_api : axios;
const POLL_MS = 60000;
let started = false;
let live = false;

const shape = (n) => {
  const kind = KINDS[n.type] || { title: n.type, bn: n.type, icon: "fa-regular fa-bell" };
  const link = n.target && kind.path ? `#${kind.path}${encodeURIComponent(n.target)}` : null;
  return { id: n.id, title: kind.title, bn: kind.bn, icon: kind.icon, meta: n.text, at: n.at, read: n.read, link };
};
const alerts_state = () => (!is_framed && "Notification" in window ? Notification.permission : "unsupported");

export const global_store = defineStore("global_store", {
  state: () => ({
    notifications: [],
    unread_count: 0,
    // "default" = not asked yet, "granted", "denied" or "unsupported"
    desktop_alerts: alerts_state(),
    // Kept for backwards compatibility with older header code.
    unseen_vouchers: [],
  }),

  actions: {
    async start_notifications() {
      if (started) return;
      started = true;
      const first = await this.load_notifications();
      setInterval(() => !live && this.load_notifications(true), POLL_MS);
      if (first?.pusher) this.listen(first);
    },

    async load_notifications(announce = false) {
      try {
        const { data } = (await api.get("notifications", { noCache: true })).data;
        const newest = Math.max(0, ...this.notifications.map((n) => n.id));
        this.notifications = data.items.map(shape);
        this.unread_count = data.unread;
        if (announce) this.notifications.filter((n) => n.id > newest && !n.read).reverse().forEach((n) => this.show(n));
        return data;
      } catch {
        return null; // the bell must never disturb the page
      }
    },

    async listen({ pusher, channel }) {
      const { default: Pusher } = await import("pusher-js");
      const client = new Pusher(pusher.key, {
        cluster: pusher.cluster,
        channelAuthorization: {
          customHandler: async ({ socketId, channelName }, done) => {
            try {
              done(null, (await api.post("notifications/auth", { socket_id: socketId, channel_name: channelName })).data);
            } catch (e) {
              done(e, null);
            }
          },
        },
      });
      const room = client.subscribe(channel);
      room.bind("pusher:subscription_succeeded", () => {
        live = true;
        this.load_notifications(true); // whatever came while the connection was away
      });
      room.bind("pusher:subscription_error", () => (live = false));
      client.connection.bind("state_change", ({ current }) => current !== "connected" && (live = false));
      room.bind("notified", (n) => {
        if (this.notifications.some((x) => x.id === n.id)) return;
        const item = shape(n);
        this.notifications = [item, ...this.notifications].slice(0, 20);
        this.unread_count++;
        window.clear_api_cache?.(); // the lists must show it too
        this.show(item);
      });
    },

    /** A note in the corner; and one from the computer or phone when the panel is not in front */
    show(item) {
      window.s_notice?.(item.title, item.meta, () => this.open(item));
      if (this.desktop_alerts !== "granted" || !document.hidden) return;
      try {
        const note = new Notification(locale.value === "bn" ? item.bn : item.title, { body: item.meta, tag: `bell-${item.id}` });
        note.onclick = () => {
          window.focus();
          this.open(item);
          note.close();
        };
      } catch {
        // some phones do not allow it from a page
      }
    },

    open(item) {
      this.mark_notification_read(item.id);
      if (item.link) location.hash = item.link;
    },

    async ask_desktop_alerts() {
      this.desktop_alerts = await Notification.requestPermission();
    },

    mark_notification_read(id) {
      const item = this.notifications.find((n) => n.id === id);
      if (!item || item.read) return;
      item.read = true;
      this.unread_count = Math.max(0, this.unread_count - 1);
      api.post("notifications/read", { id }).catch(() => {});
    },

    mark_all_notifications_read() {
      this.notifications.forEach((n) => (n.read = true));
      this.unread_count = 0;
      api.post("notifications/read").catch(() => {});
    },
  },
});
