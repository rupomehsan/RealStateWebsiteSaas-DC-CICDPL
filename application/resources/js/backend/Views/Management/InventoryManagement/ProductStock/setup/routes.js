import { RouterView } from "vue-router";
import setup from ".";

const meta = { permission: setup.permission_slugs?.view };

export default {
    path: setup.route_path,
    component: RouterView,
    children: [
        { path: "all", name: "All" + setup.route_prefix, component: () => import("../../Stock/StockList.vue"), meta },
        { path: "history", name: "StockHistory", component: () => import("../../Stock/StockHistory.vue"), meta },
        { path: "report", name: "StockReport", component: () => import("../../Stock/StockReport.vue"), meta },
    ],
};
