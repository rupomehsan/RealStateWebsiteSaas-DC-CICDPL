import { computed } from "vue";

/**
 * Sizes, colours … that have their own stock and price. `product` is a function that returns the product, `chosen` the
 * reactive { attribute name: value } of the page. Works for products without variants too: then nothing has to be chosen.
 */
export function useVariant(product, chosen) {
  const list = computed(() => product()?.variants || []);
  const names = computed(() => (list.value.length ? Object.keys(list.value[0].options) : []));
  const here = (v) => v.stock === null || v.stock > 0;
  const fits = (v, options) => names.value.every((name) => !options[name] || String(v.options[name]) === String(options[name]));

  const variant = computed(() => (names.value.length && names.value.every((name) => chosen[name]) ? list.value.find((v) => fits(v, chosen)) || null : null));
  /** The first thing the buyer still has to choose */
  const missing = computed(() => names.value.find((name) => !chosen[name]) || "");
  /** "gone": not to be had at all; "other": only with another size or colour than the chosen one */
  const state = (name, value) => {
    if (!names.value.includes(name)) return "";
    const same = list.value.filter((v) => here(v) && String(v.options[name]) === String(value));
    return !same.length ? "gone" : same.some((v) => fits(v, { ...chosen, [name]: value })) ? "" : "other";
  };
  /** After a choice: what does not go with it is let go, so the buyer never gets stuck */
  const settle = (name) => {
    if (!names.value.includes(name) || list.value.some((v) => here(v) && fits(v, chosen))) return;
    names.value.filter((other) => other !== name).forEach((other) => delete chosen[other]);
  };

  const now = computed(() => {
    const p = product() || {};
    const v = variant.value;
    return v
      ? { price: v.price, to: null, old: v.old, quantity: v.stock, in_stock: here(v), image: v.image || p.image, sku: v.sku || p.sku }
      : { price: p.price, to: p.price_to, old: p.old, quantity: p.quantity, in_stock: p.in_stock, image: p.image, sku: p.sku };
  });

  return { variant, missing, state, settle, now };
}
