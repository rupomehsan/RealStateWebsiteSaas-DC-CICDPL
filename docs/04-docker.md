# ৪. Docker কীভাবে সাজানো

ফাইল: `infrastructure/docker/`

## ৬টা container

| Container | Image | কাজ |
|---|---|---|
| `ecommerce-nginx-1` | `ecommerce-nginx` | বাইরের অনুরোধ নেয় (`127.0.0.1:8080`), ছবি-CSS-JS দেয় |
| `ecommerce-app-1` | `ecommerce-app` | Laravel (PHP-FPM, 9000 port) |
| `ecommerce-queue-1` | `ecommerce-queue` | পেছনের কাজ: email, নতুন দোকান সাজানো, Facebook-এ বিক্রির খবর |
| `ecommerce-scheduler-1` | `ecommerce-scheduler` | প্রতি মিনিটে সময়সূচির কাজ দেখে |
| `ecommerce-mysql-1` | `mysql:8.0` | database |
| `ecommerce-redis-1` | `redis:7-alpine` | cache, session, queue |

- App, queue আর scheduler একই কোড, শুধু চালানোর কমান্ড আলাদা।
- MySQL আর Redis-এর কোনো port বাইরে খোলা নেই। সার্ভারের বাইরে থেকে ঢোকা যায় না।
- সবগুলোতে `restart: unless-stopped`, তাই সার্ভার restart হলে নিজে চালু হয়।

## Image কীভাবে তৈরি হয় (Dockerfile-এর ৫ ধাপ)

| ধাপ | কী করে |
|---|---|
| `frontend` | Node 20 দিয়ে `npm ci` ও `npm run build` |
| `php-base` | PHP 8.2 ও দরকারি extension |
| `dependencies` | `composer install --no-dev` |
| `app` | কোড, vendor আর তৈরি frontend এক জায়গায় |
| `nginx` | শুধু `public` ফোল্ডার, PHP কোড থাকে না |

## ডাটা কোথায় থাকে (volume)

| Volume | কী থাকে |
|---|---|
| `docker_mysql_data` | **পুরো database** |
| `docker_public_uploads` | **আপলোড করা সব ছবি** |
| `docker_laravel_storage` | log, লগইনের key |
| `docker_redis_data` | cache, session, queue |

Container মুছে নতুন বানালেও এগুলো থাকে। নামে `docker_` আছে কারণ শুরুতে project-এর নাম `docker` ছিল। পরে নাম বদলেছে, কিন্তু ডাটা যাতে না হারায় তাই volume-এর নাম বদলানো হয়নি। Compose-এ `external: true` দেওয়া, তাই `dc down -v` দিলেও এগুলো মোছে না।

## দুটো সেটিং ফাইল

| ফাইল | কে পড়ে |
|---|---|
| `.env.docker` | MySQL-এর নাম ও password। **`--env-file .env.docker` বাদ দিলে কিছু চলবে না** |
| `application/.env` | Laravel |

Compose নিজে `DB_*`, `REDIS_HOST`, `CACHE_DRIVER`, `QUEUE_CONNECTION` আর `SESSION_DRIVER` বসায়। তাই `application/.env`-এ `SESSION_DRIVER=file` লেখা থাকলেও আসলে Redis চলে।

## নিরাপত্তার সেটিং

- **`nginx/default.conf`:** শুধু `/index.php` চলে। `uploads` ফোল্ডারের php, html, svg বা js ফাইল খোলে না।
- **`php/web.conf`:** ওয়েব থেকে `exec`, `shell_exec` ধরনের কমান্ড বন্ধ।
- **`php/app.ini`:** error পর্দায় দেখায় না, log-এ লেখে। এক ফাইল সর্বোচ্চ ১০ MB, একবারে মোট ৫০ MB।

## রোজকার কমান্ড

```bash
dc ps                                   # সব চলছে কি না
docker logs --tail 100 ecommerce-app-1  # অ্যাপের log
docker logs --tail 100 ecommerce-queue-1
docker exec -it ecommerce-app-1 bash    # ভেতরে ঢোকা
docker exec ecommerce-app-1 php artisan cache:clear
docker exec ecommerce-app-1 php artisan queue:failed
dc restart queue
```

Database-এ ঢোকা:
```bash
docker exec -it ecommerce-mysql-1 sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot "$MYSQL_DATABASE"'
```

## নতুন কোনো project-এ একই নিয়ম

Compose ফাইলের একদম উপরে শুধু `name: project-er-nam` লিখুন। `container_name` লিখবেন না, Docker নিজেই `নাম-app-1` বানাবে। পুরো গাইড: [নতুন Laravel project Docker দিয়ে live করা](guides/docker-new-project.md)।
