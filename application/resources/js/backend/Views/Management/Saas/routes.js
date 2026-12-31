import Backup from "./Backup.vue";
import BackupPictures from "./BackupPictures.vue";
import Billing from "./Billing.vue";
import DemoProducts from "./DemoProducts.vue";
import Domains from "./Domains.vue";
import Upgrade from "./Upgrade.vue";

/** SaaS pages inside the website admin. */
export default [
  { path: "billing", name: "SaasBilling", component: Billing, meta: { permission: "billing-manage" } },
  { path: "backup", name: "ShopBackup", component: Backup, meta: { permission: "billing-manage" } },
  { path: "backup/pictures/:kind", name: "BackupPictures", component: BackupPictures, meta: { permission: "billing-manage" } },
  { path: "demo-products/generate", name: "DemoProductsMake", component: DemoProducts, meta: { permission: "product-create" } },
  { path: "demo-products/remove", name: "DemoProductsRemove", component: DemoProducts, meta: { permission: "product-delete" } },
  { path: "upgrade", name: "SaasUpgrade", component: Upgrade },
  { path: "onboarding", redirect: "/dashboard" }, // the old setup wizard: links in sent e-mails and bookmarks
  { path: "domains", name: "SaasDomains", component: Domains, meta: { permission: "settings-edit" } },
];
