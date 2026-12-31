/**
 * Choices of a category box: every main category, each followed by its own sub-categories ("Clothing › Shirts", set in
 * by `depth`). `without` leaves out one category (by slug) and all that is under it: it cannot go under itself.
 */
export const category_tree = (categories, without = null) => {
  const rows = (categories || []).map((c) => ({ ...c, parent: Number(c.parent_category_id) || null }));   // comes as text
  const known = new Set(rows.map((c) => c.id));
  const order = (a, b) => (a.display_order ?? 9999) - (b.display_order ?? 9999) || a.id - b.id;
  const under = (parent) => rows.filter((c) => (known.has(c.parent) ? c.parent : null) === parent).sort(order);
  const out = [];
  const seen = new Set();
  const walk = (list, path) =>
    list.forEach((c) => {
      if (seen.has(c.id) || (without && c.slug === without)) return;
      seen.add(c.id);
      const names = [...path, c.category_name];
      out.push({ label: names.join(" › "), value: c.id, depth: path.length });
      walk(under(c.id), names);
    });
  walk(under(null), []);
  return out;
};
