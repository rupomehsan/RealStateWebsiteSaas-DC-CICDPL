# ১০. নতুন কাজ করার নিয়ম (developer)

## নতুন মডিউল বানানো
```bash
php artisan make:module ProductManagement/Brand [title:string-150,image:string-100] --vue
```
এতে migration, model, controller, action, route, permission, Vue পেজ আর মেনু তৈরি হয়। সব কমান্ড ও field-এর ধরন: [reference/CommandInstruction.md](reference/CommandInstruction.md)।

| কমান্ড | কাজ |
|---|---|
| `make:module` | পুরো মডিউল |
| `make:table` | শুধু টেবিল |
| `run:modules` | `application/docs/Command.txt`-এর সব মডিউল |
| `delete:module` | একটা মডিউল মোছা |
| `delete:modules` | `application/docs/DeleteModules.txt`-এর সব মোছা |

ওই দুটো `.txt` ফাইল কমান্ড পড়ে, তাই `application/docs`-এ রাখা। সরাবেন না।

## পেজ বানানোর নিয়ম
- **তালিকার পেজে project-এর নিজের table design ব্যবহার করুন** (`crud-page`, `crud-table`, উপরে tab ও search, নিচে page নম্বর)। নতুন design বানাবেন না। নমুনা: `resources/js/backend/Views/Management/PromoCodeManagement/PromoCode/pages/All.vue`।
- বাধ্যতামূলক ঘরের পাশে লাল `*`।
- ফর্মে আগে সাধারণ ঘর, তারপর ছবি, শেষে বড় লেখার ঘর।
- ফোনে (৩৬০ px) পেজ পাশে সরে কি না দেখুন।

## দুই ভাষা

| কোথায় | ইংরেজি কোথায় লেখা |
|---|---|
| Admin panel | `resources/js/backend/plugins/i18n/phrases.js` (`["English", "বাংলা"]`) |
| সার্ভারের বার্তা, মূল সাইট | `lang/en.json` (বাংলা লেখাটাই key) |
| Pro দোকানের ওয়েবসাইট | `resources/js/frontend/Pages/Themes/Business/lang/en.js` |

## যে কাজ এক জায়গা দিয়েই করতে হবে

| কাজ | শুধু এটা দিয়ে |
|---|---|
| স্টক বাড়ানো-কমানো | `App\Support\Stock` |
| হিসাবে লেখা | `App\Support\Accounts` |
| কাস্টমার যোগ | `App\Support\Crm` |
| POS বিক্রি | `App\Support\PosService` |
| ফেরত | `App\Support\SaleReturns` |
| ফাইল আপলোড | `App\Support\SafeUpload` |
| দোকানের email | `App\Support\ShopMail` |

সরাসরি টেবিল বদলালে সংখ্যা মিলবে না।

## Migration-এর নিয়ম
- `create_…` নামের ফাইল `2026_…` নামের **পরে** চলে। তাই পুরোনো টেবিলে column যোগ করলে আগে `Schema::hasTable` ও `hasColumn` দেখুন।
- দোকানের নতুন টেবিলে column `nullable` রাখুন, নইলে isolation test আটকায়।
- পুরোনো column বা তথ্য মুছবেন না।

## পরীক্ষা (test)
Test আলাদা database-এ চলে, আসল তথ্যে হাত দেয় না। নাম `ces_saas_test` হতে হবে।

```bash
docker exec ecommerce-mysql-1 sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "CREATE DATABASE IF NOT EXISTS ces_saas_test"'
```

তারপর project-এর root থেকে (নামের জায়গায় যে test চালাতে চান):
```bash
PW=$(docker exec ecommerce-mysql-1 printenv MYSQL_ROOT_PASSWORD)
docker run --rm --network ecommerce_ces_network \
  -e DB_HOST=mysql -e DB_USERNAME=root -e DB_PASSWORD="$PW" -e T="StockTest|PosTest" \
  -v "$PWD/application/vendor:/var/www/html/vendor:ro" ecommerce-app sh -c '
    cp .env.example .env; rm -f bootstrap/cache/*.php
    php artisan key:generate -q; php artisan passport:keys --force -q
    php -d memory_limit=1G vendor/bin/phpunit --filter "$T"'
```
- সব test চালাতে `--filter "$T"` বাদ দিন।
- শেষ build-এর কোড পরীক্ষা হয়, তাই কোড বদলালে আগে build করুন।
- একবার `application/` ফোল্ডারে `composer install` চালানো থাকতে হবে।

GitHub-এ push করলে `.github/workflows/tests.yml` সব test নিজে চালায়। ব্যর্থ হলে GitHub email পাঠায়। ফল: GitHub → repository → **Actions**।

৩০ ডিসেম্বরের পুরো ফল: ৩২৭টা test, ০ ব্যর্থ, ৩টা বাদ।

- নতুন test `Tests\TenancyTestCase` থেকে বানান।
- মাঝে মাঝে local-এ একটা test 401 দিলে আবার চালান, WSL-এর ঘড়ির সমস্যা।

## Commit-এর আগে
```bash
git status
git diff --cached | grep -iE "password|secret|token"
```
