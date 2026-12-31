# ৩. নিজের কম্পিউটারে চালানো

## যা লাগবে
- Windows হলে WSL2 (Ubuntu) আর Docker Desktop, WSL integration চালু
- Git, আর GitHub-এ SSH key

PHP, Node বা MySQL আলাদা করে লাগবে না, সব Docker-এর ভেতরে আছে।

## এই কম্পিউটারে প্রতিদিন

Docker Desktop চালু করলেই container-গুলো নিজে চালু হয়। তারপর খুলুন:

| ঠিকানা | কী |
|---|---|
| http://localhost:8084 | মূল সাইট, `/login`-এ platform admin |
| http://demo-basic.localhost:8084 | Basic ডেমো |
| http://demo-medium.localhost:8084 | Medium ডেমো |
| http://demo-pro.localhost:8084 | Pro ডেমো |

ডেমো দোকানের লগইন `superadmin@gmail.com`, platform admin `platform@admin.com`। দুটোরই password `@12345678`। **এটা শুধু local-এর জন্য, live-এ কখনো ব্যবহার করবেন না।**

## লম্বা কমান্ড ছোট করা (একবারই)

```bash
echo "alias dc='docker compose --env-file .env.docker -f infrastructure/docker/docker-compose.yml'" >> ~/.bashrc
source ~/.bashrc
```

এই ডকুমেন্টের সব `dc` কমান্ড project-এর root ফোল্ডার থেকে চালাতে হবে।

## নতুন কম্পিউটারে প্রথমবার

**১. কোড আনুন**
```bash
git clone <এই প্রজেক্টের repo> real-estate
cd real-estate
```

**২. দুটো গোপন ফাইল বানান**
```bash
cp application/.env.example application/.env
nano .env.docker
```

`.env.docker`-এ চারটা লাইন, password নিজে ঠিক করবেন:
```
MYSQL_ROOT_PASSWORD=
MYSQL_DATABASE=
MYSQL_USER=
MYSQL_PASSWORD=
```

`application/.env`-এ local-এর জন্য:
```
APP_ENV=local
APP_URL=http://localhost:8084
TENANCY_BASE_DOMAIN=localhost
```

**৩. ডাটা রাখার জায়গা** `dc up` নিজেই বানায়।

**৪. বানান ও চালান**
```bash
dc build
dc run --rm app php artisan key:generate --show   # যা দেখাবে, .env-এর APP_KEY-তে বসান
dc up -d
```

**৫. টেবিল ও লগইনের key**
```bash
dc run --rm -T app sh -s < infrastructure/scripts/migrate-all.sh
docker exec realestate-app-1 php artisan passport:keys
docker exec realestate-app-1 php artisan passport:client --personal --name=RealEstate
docker exec realestate-app-1 chown www-data:www-data storage/oauth-private.key storage/oauth-public.key
```

`passport:keys` "already exist" বললে সমস্যা নেই।

**৬. শুরুর তথ্য** (permission, প্ল্যান, সাইটের লেখা, platform admin)
```bash
for s in 'Modules\Management\UserManagement\Role\Database\Seeders\PermissionSeeder' \
         'Modules\Management\SaaSManagement\Plan\Database\Seeders\Seeder' \
         'Modules\Management\SaaSManagement\SiteContent\Database\Seeders\Seeder' \
         'Modules\Management\SaaSManagement\PlatformAdmin\Database\Seeders\Seeder'; do
  docker exec realestate-app-1 php artisan db:seed --force --class="$s"
done
```

তারপর `/signup` থেকে দোকান খুলে দেখুন। ডেমো দোকান বানাতে `Faker` লাগে, যেটা image-এ নেই (image `--no-dev` দিয়ে তৈরি)। তাই তার জন্য host-এর `vendor` ফোল্ডার mount করতে হয়:

```bash
dc run --rm -v "$PWD/application/vendor:/var/www/html/vendor:ro" app php artisan db:seed
```

এর আগে `application/`-এ `composer install` চালানো থাকতে হবে।

> ধাপগুলো এই project-এর কোড আর আগে যা চালানো হয়েছে তা থেকে লেখা। একদম খালি কম্পিউটারে শুরু থেকে শেষ একটানা চালিয়ে দেখা হয়নি।

## কোড বদলালে

কোড image-এর ভেতরে থাকে, তাই **যেকোনো বদলের পর নতুন করে build লাগে**:

```bash
dc build app nginx queue scheduler && dc up -d
docker exec realestate-app-1 php artisan cache:clear
```

| কী বদলালেন | কী করবেন |
|---|---|
| PHP, Vue, CSS | উপরের build |
| নতুন migration | build-এর পর `migrate-all.sh` |
| শুধু `.env` | `dc up -d` |

## কখনো চালাবেন না

| কমান্ড | কেন |
|---|---|
| `npm run reload` · `php artisan db:wipe` · `migrate:fresh` | পুরো database মুছে যায় |
| `docker volume prune -a` · `docker volume rm docker_mysql_data` | database আর ছবি মুছে যায় |

## জেনে রাখুন
- **Local অ্যাপ আসল email পাঠায়** (platform admin-এর Settings-এ SMTP দেওয়া থাকলে)। পরীক্ষায় বানানো ঠিকানা দেবেন না।
- **লগইন করলে আবার লগইন পেজ এলে** আরেকবার চাপুন। WSL-এর ঘড়ি মাঝে মাঝে প্রায় ১ সেকেন্ড পিছিয়ে যায়।
