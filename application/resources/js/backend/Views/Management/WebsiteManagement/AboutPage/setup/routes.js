import setup from ".";
import All from "../pages/All.vue";
import Layout from "../pages/Layout.vue";

const { route_prefix, route_path, permission_slugs } = setup;
const page = { name: "All" + route_prefix };

/** One page, no list: the old addresses of the list lead to the form */
export default {
    path: route_path,
    component: Layout,
    children: [
        { path: "all", ...page, component: All, meta: { permission: permission_slugs?.view } },
        { path: "create", name: "Create" + route_prefix, redirect: page },
        { path: "details/:id", name: "Details" + route_prefix, redirect: page },
        { path: "edit/:id", name: "Edit" + route_prefix, redirect: page },
    ],
};
