// Helpers of the real estate website.
import { locale, t } from "../../../Shared/i18n.js";

/** 12500000 -> "৳ 1.25 Crore": the way prices are said in Bangladesh. */
export function price(value) {
  const n = Number(value);
  if (!n) return t("দাম জানতে যোগাযোগ করুন");
  const short = (v) => v.toLocaleString("en-IN", { maximumFractionDigits: 2 });
  if (n >= 1e7) return `৳ ${short(n / 1e7)} ${t("কোটি")}`;
  if (n >= 1e5) return `৳ ${short(n / 1e5)} ${t("লাখ")}`;
  return `৳ ${short(n)}`;
}

export const PURPOSE = { sale: "বিক্রয়", rent: "ভাড়া" };
export const STATE = { available: "পাওয়া যাচ্ছে", booked: "বুকড", sold: "বিক্রি হয়েছে", rented: "ভাড়া হয়েছে" };
export const STAGE = { upcoming: "আসছে", ongoing: "চলমান", completed: "সম্পন্ন" };

export const number = (v) => Number(v).toLocaleString("en-IN");
export const month = (v) => (v ? new Date(v).toLocaleDateString(locale.value === "bn" ? "bn-BD" : "en-GB", { month: "long", year: "numeric" }) : "");
export const tel = (v) => String(v || "").replace(/[^\d+]/g, "");
export const embed = (link) => /^https:\/\/(www|maps)\.google\.[a-z.]+\/maps\/embed/.test(link || "");
