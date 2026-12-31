# ২. ফোল্ডারের গঠন

```
EcommerceSolution/
├── application/                 ← Laravel + Vue কোড
│   ├── Modules/
│   │   ├── Management/          ← সব মডিউল (Product, Order, CRM …)
│   │   ├── Commands/            ← make:module, run:modules …
│   │   ├── Controllers/Frontend ← ওয়েবসাইটের পেজ
│   │   ├── Helpers/ · Routes/ · Mail/
│   ├── app/
│   │   ├── Support/             ← মূল নিয়মগুলো (Stock, Crm, Accounts …)
│   │   ├── Tenancy/             ← দোকান চেনা, billing, ডোমেইন যাচাই
│   │   ├── Http/Middleware/     ← প্রতিটা অনুরোধের আগে যা চলে
│   │   └── Console/             ← saas:* কমান্ড ও সময়সূচি
│   ├── config/                  ← packages.php, tenancy.php, site_content.php …
│   ├── database/                ← মূল migration ও seeder
│   ├── lang/en.json             ← বাংলা লেখার ইংরেজি
│   ├── resources/js/backend/    ← admin panel (Vue)
│   ├── resources/js/frontend/   ← ওয়েবসাইট ও ৩টা থিম (Vue)
│   ├── tests/Feature/Saas/      ← স্বয়ংক্রিয় পরীক্ষা
│   ├── docs/                    ← শুধু Command.txt ও DeleteModules.txt (কমান্ড এগুলো পড়ে)
│   └── .env                     ← গোপন সেটিং, Git-এ যায় না
├── infrastructure/
│   ├── docker/                  ← Dockerfile, docker-compose.yml, nginx, php সেটিং
│   └── scripts/                 ← backup, health-check, custom-domains, migrate-all
├── deploy/saas/                 ← Docker ছাড়া VPS-এ বসানোর পুরোনো পদ্ধতি
├── docs/                        ← এই ডকুমেন্টেশন
├── .github/workflows/tests.yml  ← GitHub-এ push করলে পরীক্ষা চলে
└── .env.docker                  ← database-এর password, Git-এ যায় না
```

## একটা মডিউলের ভেতরে

যেমন `application/Modules/Management/ProductManagement/Brand/`:

| ফোল্ডার | কাজ |
|---|---|
| `Routes/Route.php` | API-র ঠিকানা |
| `Controller/` | অনুরোধ নেয়, Action-কে দেয় |
| `Actions/` | আসল কাজ: তালিকা, সেভ, বদল, মোছা |
| `Validations/` | ফর্মের নিয়ম |
| `Database/Models` · `Migrations` · `Seeders` | টেবিল ও নমুনা |

এর পেজ থাকে `resources/js/backend/Views/Management/ProductManagement/Brand/`-এ।

মডিউলের তালিকা: [modules/README.md](modules/README.md) · কোডের বিস্তারিত: [reference/ARCHITECTURE.md](reference/ARCHITECTURE.md)
