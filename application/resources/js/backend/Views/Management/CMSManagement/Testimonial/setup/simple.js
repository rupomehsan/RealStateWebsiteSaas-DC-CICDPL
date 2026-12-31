import setup from ".";
import { store } from "../store";
import { auth_store } from "@/GlobalStore/auth_store";

const LISTS = ["select_fields", "sort_by_cols", "table_header_data", "table_row_data", "quick_view_data"];
const FULL = { prefix: setup.prefix, ...Object.fromEntries(LISTS.map((list) => [list, [...setup[list]]])) };
const NOT_SIMPLE = ["customer_location", "from_order_id", "is_featured", "is_published", "display_order"];

/** Basic and Medium call these "Reviews" and fill in four things; Professional has the full form (and product reviews besides). */
export const isSimple = () => auth_store().auth_info?.package?.key !== "pro";

/** Names and columns for the package of now. */
export function fitPackage() {
  const simple = isSimple();
  setup.prefix = simple ? "Review" : FULL.prefix;
  setup.details_page_title = `Details ${setup.prefix}`;
  LISTS.forEach((list) => {
    setup[list] = FULL[list].filter((key) => !simple || !NOT_SIMPLE.includes(key));
  });
  store().$patch((state) => {
    state.select_fields = setup.select_fields;
    state.sort_by_cols = setup.sort_by_cols;
  });
}
