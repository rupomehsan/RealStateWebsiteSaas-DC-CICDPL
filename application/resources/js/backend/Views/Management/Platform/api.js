import axios from "axios";
import Swal from "sweetalert2";

/**
 * Platform admin API client. Uses its own Sanctum token ("platform_token"),
 * never the website admin's "auth_token": the two logins open different doors.
 */
export const TOKEN_KEY = "platform_token";

const api = axios.create({ baseURL: location.origin + "/api/platform/" });

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY);
  if (token) config.headers.Authorization = `Bearer ${token}`;
  config.headers.Accept = "application/json";
  return config;
});

api.interceptors.response.use(
  (r) => r,
  (error) => {
    if (error.response?.status === 401 && !error.config.url.endsWith("login")) {
      localStorage.removeItem(TOKEN_KEY);
      location.href = "/login";
    }
    return Promise.reject(error);
  }
);

/** First readable error message from a failed request. */
export function errorMessage(error) {
  const d = error?.response?.data;
  if (d?.errors) return Object.values(d.errors).flat()[0];
  return d?.message || error?.message || "Something went wrong. Please try again.";
}

/** One-time login address of a website's admin, as its owner. Every use is in the audit log. */
export const shop_admin_url = async (id) => (await api.post(`tenants/${id}/impersonate`)).data.data.url;

/** Asks for the website's short name, then deletes it for good. True when it is gone. */
export async function delete_shop({ id, name, slug }) {
  const body = document.createElement("div");
  const line = (text, tag = "p") => body.appendChild(Object.assign(document.createElement(tag), { textContent: text }));
  line(name, "h5");
  line("Its website, products, orders, customers, photos and logins are all deleted. This cannot be undone.");
  line("Paid invoices stay for your accounts.");
  line("To confirm, type this:").className = "mb-1";
  Object.assign(line(slug, "b"), { translate: false });

  const { isConfirmed } = await Swal.fire({
    title: "Delete this website for good?",
    html: body,
    icon: "warning",
    input: "text",
    inputAttributes: { autocomplete: "off", autocapitalize: "off", spellcheck: "false", "aria-label": "Shop name to confirm" },
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonText: "Delete for good",
    showLoaderOnConfirm: true,
    allowOutsideClick: () => !Swal.isLoading(),
    async preConfirm(typed) {
      if (typed.trim() !== slug) return Swal.showValidationMessage("The name does not match.");
      try {
        await api.delete(`tenants/${id}`, { data: { confirm: slug } });
        return true;
      } catch (e) {
        Swal.showValidationMessage(errorMessage(e));
      }
    },
  });
  if (isConfirmed) window.s_alert("Shop deleted");
  return isConfirmed;
}

export const taka = (n) => "৳" + Number(n || 0).toLocaleString("en-IN", { maximumFractionDigits: 2 });
export const date = (v) => (v ? new Date(v).toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" }) : "—");

export default api;
