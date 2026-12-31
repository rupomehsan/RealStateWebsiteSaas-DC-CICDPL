import axios from "axios";

export { clock, taka } from "../../Pos/receipt.js";

/** Reads and writes under /inventory; the message of a refusal is shown, and the promise fails */
export const get = async (path, params = {}) => (await axios.get(`inventory/${path}`, { params: Object.fromEntries(Object.entries(params).filter(([, v]) => v !== "" && v !== null && v !== undefined)), noCache: true })).data.data;
export async function send(path, data = {}) {
  try {
    return (await axios.post(`inventory/${path}`, data)).data.data;
  } catch (error) {
    const answer = error.response?.data;
    window.s_alert(Object.values(answer?.errors || {})[0]?.[0] || answer?.message || "Something went wrong. Please try again.", "error");
    throw error;
  }
}
export const picture = (path) => (/^https?:|^\//.test(path) ? path : `/${path}`);
export const today = (back = 0) => new Date(Date.now() - back * 86400000).toLocaleDateString("en-CA", { timeZone: "Asia/Dhaka" });
export const REASON = { opening: "Opening stock", purchase: "Purchase", sale: "Website sale", pos: "Counter sale", cancel: "Order cancelled", return: "Returned", count: "Counted again", damage: "Damaged", lost: "Lost", found: "Found" };
export const stock_class = (n, low = 5) => (n === null ? "" : n <= 0 ? "out" : n <= low ? "low" : "");
export const stock_text = (n) => (n === null ? "Not counted" : n);
