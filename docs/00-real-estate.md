# রিয়েল এস্টেট SaaS: আগে এটা পড়ুন

এই প্রজেক্ট ecommerce SaaS থেকে কপি করে বানানো (Laravel 10, Vue 3)। কাঠামো একই, কাজ আলাদা: প্রতিটি customer নিজের রিয়েল এস্টেট ওয়েবসাইট নিজে চালান।

> `docs/`-এর বাকি ফাইলগুলো (০১, ০২, ০৪–১৫) পুরোনো ecommerce প্রজেক্টের। সেখানকার server, domain আর port 8080 **এই প্রজেক্টের নয়**। ওই deploy কমান্ড এখানে চালাবেন না।

## চালানো
প্রজেক্টের root থেকে:

| কমান্ড | কাজ |
|---|---|
| `./dev up` | চালু |
| `./dev down` | বন্ধ (ডাটা থাকে) |
| `./dev build` | Vue, CSS বা `public/` বদলালে |
| `./dev migrate` | নতুন টেবিল |
| `./dev artisan ...` | artisan কমান্ড |

PHP ফাইল বদলালে build লাগে না।

## ঠিকানা (শুধু local)
- http://localhost:8084 (platform, `/login`-এ platform admin)
- http://demo-basic.localhost:8084, http://demo-medium.localhost:8084, http://demo-pro.localhost:8084 (`/login`-এ admin)

লগইন `docs/03-local-setup.md`-এ। Live করার আগে সব password বদলাতে হবে।

## কোথায় কী
| জিনিস | জায়গা |
|---|---|
| Property, Property type, Project, Agent, Inquiry | `application/Modules/Management/EstateManagement/` |
| Admin পেজ | `application/resources/js/backend/Views/Management/EstateManagement/` |
| ওয়েবসাইটের পেজ | `application/resources/js/frontend/Pages/Themes/Estate/` |
| ওয়েবসাইটের controller | `application/Modules/Controllers/Frontend/EstateController.php` |
| কোন package-এ কী | `application/config/packages.php` |
| Platform-এর লেখা | `application/config/site_content.php`, পরে Admin → Website |
| Demo তথ্য | `.../SaaSManagement/Tenant/Database/Seeders/Estate/` |

## Package
- **Basic:** property, inquiry, ওয়েবসাইটের লেখা
- **Medium:** + project, agent, custom page
- **Pro:** + blog, video gallery, একাধিক অফিস

পুরোনো দোকানের module (order, POS, stock, courier) মোছা হয়নি, `config/packages.php`-এর `$commerce` তালিকা দিয়ে বন্ধ।

## Test
`tests/Feature/Saas/EstateTest.php` নতুন অংশের। দোকানের পুরোনো test `TenancyTestCase::CLOSED_SHOP_TESTS`-এ skip করা। Test আলাদা `realestate_test` database-এ চলে; PHPUnit লাগে, যা Docker image-এ (`--no-dev`) নেই।
