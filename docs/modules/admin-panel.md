# Admin panel: মেনু, dashboard, user, email, backup

## Pro-র মেনু
| অংশ | ভেতরে |
|---|---|
| **Overview** | Dashboard, Accounts dashboard, Website content |
| **E-commerce** | Product, Order (Returns & refunds সহ), Website (Blog সহ), Configuration |
| **Inventory & stock** | Stock, Purchases, Stock history, Sales and profit, Suppliers, Source types |
| **Accounts** | Transactions, Receivable & payable, Books, Reports, Setup, Profit calculator |
| **CRM** | Customers, Groups, Follow-ups, Messages |
| **Marketing** | Promo codes, Unfinished orders, Ad report, Pixels & tracking |
| **Download & backup** | Database backup, Images backup, Demo products, Clear cache |
| **My shop** | Billing, Upgrade, Custom domain, Template |
| **System** | Users, Roles, Site Settings, Profile |

POS বোতাম header-এর মাঝখানে। মেনুর কোড: `resources/js/backend/Views/Layouts/Partials/Sidebar/Index.vue`।

## Dashboard
বিক্রি, অর্ডার, স্টক, ক্রেতা আর হিসাবের card ও chart। টাকা ও পাওনার card শুধু Accounts চালু থাকলে দেখায়। যার যে অনুমতি নেই, সে ওই card পায় না।

## User ও role
- **Owner** role সব পারে, মোছা যায় না।
- নতুন role-এ মেনু ধরে অনুমতি দেওয়া যায়, শুধু দোকানের প্যাকেজে যা আছে।
- এক দোকানের user অন্য দোকানে ঢুকতে পারে না।

## Notification
নতুন অর্ডার, বার্তা, ফলো-আপ: উপরের ঘণ্টায় সঙ্গে সঙ্গে আসে (Pusher)। Browser-এর অনুমতি দিলে desktop-এও দেখায়।

## Email
| কে পাঠায় | কোথায় সেট |
|---|---|
| দোকানের নিজের SMTP | দোকানের admin → Settings |
| সেটা না থাকলে platform-এর SMTP | Platform admin → Settings |

অর্ডারের email, স্বাগত email, password-এর কোড আর payment-এর খবর যায়। ৫টা design-এর একটা platform admin → Settings → **E-mail design** থেকে বাছা যায়।

## Download & backup
| মেনু | কাজ |
|---|---|
| Database backup | দোকানের সব তথ্য এক ফাইলে; Excel-এর আলাদা তালিকাও |
| Images backup | সব ছবি zip |
| Demo products | নমুনা পণ্য বানানো; মোছার সময় শুধু নমুনাই মোছে |
| Clear cache | ওয়েবসাইটে নতুন তথ্য দেখানো |

## কোড
`app/Support/{RoleAreas,AdminBell,ShopMail,EmailDesign,ShopBackup,DemoProducts}.php` · test: `DashboardTest`, `RolesAndUsersTest`, `AdminBellTest`, `ShopMailTest`, `BackupTest`
