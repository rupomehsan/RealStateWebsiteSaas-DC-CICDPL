
# ==========================================
# Stage 1: Build Vue.js / Vite frontend
# ==========================================
FROM node:20-alpine AS frontend

WORKDIR /var/www/html

COPY application/package*.json ./

RUN --mount=type=cache,target=/root/.npm npm ci --prefer-offline --no-audit --no-fund --fetch-retries=5


COPY application/ ./

RUN npm run build




# ==========================================
# Stage 2: PHP 8.2 Base Image
# ==========================================

FROM php:8.2-fpm AS php-base

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    libxml2-dev \
    libonig-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        exif \
        gd \
        intl \
        mbstring \
        pcntl \
        pdo_mysql \
        zip \
        opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*


# ==========================================
# Stage 3: Install Laravel Dependencies
# ==========================================
FROM php-base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Packages first: this layer is reused until composer.json or composer.lock changes.
# The cache keeps finished downloads, so a retry only fetches what is missing.
ENV COMPOSER_CACHE_DIR=/tmp/composer-cache
COPY application/composer.json application/composer.lock ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    for try in 1 2 3 4; do \
        composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader && exit 0; \
        sleep 3; \
    done; exit 1

COPY application/ ./

RUN composer dump-autoload --no-dev --optimize


# ==========================================
# Stage 4: Final Laravel Application Image
# ==========================================
FROM php-base AS app

WORKDIR /var/www/html

COPY infrastructure/docker/php/app.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY infrastructure/docker/php/web.conf /usr/local/etc/php-fpm.d/zz-web.conf

COPY --from=dependencies /var/www/html ./

COPY --from=frontend /var/www/html/public/build ./public/build

RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    public/uploads \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads

EXPOSE 9000

CMD ["php-fpm"]

# ==========================================
# Stage 5: Nginx Web Server
# ==========================================
FROM nginx:alpine AS nginx

WORKDIR /var/www/html

# Copy Laravel public directory from app image
COPY --from=app /var/www/html/public ./public

# Copy custom Nginx configuration
COPY infrastructure/docker/nginx/default.conf \
    /etc/nginx/conf.d/default.conf

EXPOSE 80
