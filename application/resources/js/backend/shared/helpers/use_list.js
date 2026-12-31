import { computed, reactive, ref } from "vue";

/**
 * What a list page asks the server for, and what came back.
 *   const list = useList((params) => get("/crm/customers", params), { filters: { group: "" } });
 * The template: <list-card v-bind="list.bind" v-on="list.on">, rows in list.data.items.
 */
export function useList(fetch, { filters = {}, start = {}, tab = "", tabName = "tab", search = true, data: more = {}, auto = true } = {}) {
  const data = reactive({ items: [], list: null, counts: {}, ...more });
  const f = reactive({ ...filters, ...start });
  const [q, at, loading, ready] = [ref(""), ref(tab), ref(false), ref(false)];
  let [size, turn] = [undefined, 0];

  const params = (page, limit) => ({ ...f, ...(search ? { q: q.value } : {}), ...(at.value !== "" ? { [tabName]: at.value } : {}), page, limit });
  /** Only the answer to the last question counts */
  async function load(page = 1) {
    const mine = ++turn;
    loading.value = true;
    try {
      const answer = await fetch(params(page, size));
      if (mine === turn) Object.assign(data, answer);
    } catch {
      /* the message is on the screen */
    } finally {
      if (mine === turn) [loading.value, ready.value] = [false, true];
    }
  }
  const again = () => load(data.page || 1);
  /** Every page of what is chosen now, for a file */
  async function everything() {
    const items = [];
    for (let page = 1, pages = 1; page <= pages; page++) {
      const d = await fetch(params(page, 100));
      pages = d.pages;
      items.push(...d.items);
    }
    return items;
  }
  const bind = computed(() => ({ search: search ? q.value : undefined, tab: at.value, filters: Object.keys(filters).filter((k) => f[k] !== filters[k]).length, reload: true, loading: loading.value || !ready.value, page: data.list }));
  const on = {
    search: (text) => ((q.value = text), load()),
    tab: (value) => ((at.value = value), (data.items = []), load()),
    reload: again,
    apply: () => load(),
    reset: () => (Object.assign(f, filters), load()),
    page: (page, limit) => ((size = limit ?? size), load(page)),
  };
  const no = (index) => (data.list?.from || 1) + index;
  const first = auto ? load() : null;

  return reactive({ data, f, q, tab: at, loading, ready, load, again, everything, bind, on, no, first });
}

/** One page of rows that are all here already, in the form the server answers */
export function slice(rows, page = 1, size = 10) {
  const pages = Math.max(1, Math.ceil(rows.length / size));
  const at = Math.min(page, pages);
  const link = (n, label = n) => ({ url: n >= 1 && n <= pages ? `http://x/?page=${n}` : null, label: String(label), active: n === at && label === n });
  const from = (at - 1) * size;
  const items = rows.slice(from, from + size);

  return { items, page: at, pages, total: rows.length, list: { from: from + 1, to: from + items.length, total: rows.length, per_page: size, links: [link(at - 1, ""), ...Array.from({ length: pages }, (_, i) => link(i + 1)), link(at + 1, "")] } };
}
