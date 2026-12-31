<template>
    <!-- keyed: going from create to edit must open a fresh form -->
    <router-view :key="$route.name"></router-view>
</template>

<script>
import setup from "../setup";
import { store } from "../store";
import { auth_store } from "@/GlobalStore/auth_store";

const LISTS = ["select_fields", "sort_by_cols", "table_header_data", "table_row_data", "quick_view_data"];
const FULL = Object.fromEntries(LISTS.map((list) => [list, [...setup[list]]]));
const NOT_IN_BASIC = ["category_id", "category_name", "is_featured"];

/** Basic has no categories and no featured products: leave them out of the list, details, filters, export and import. */
export default {
    created() {
        const basic = auth_store().auth_info?.package?.key === "basic";
        LISTS.forEach((list) => {
            setup[list] = FULL[list].filter((key) => !basic || !NOT_IN_BASIC.includes(key));
        });
        store().$patch((state) => {
            state.select_fields = setup.select_fields;
            state.sort_by_cols = setup.sort_by_cols;
        });
    },
}
</script>

<style></style>
