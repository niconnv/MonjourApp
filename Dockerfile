# syntax=docker/dockerfile:1

# ==========================================================================
# STAGE 1 — Install dependency PHP dengan Composer
# ==========================================================================
# Dependency PHP di-install di stage terpisah agar image final lebih bersih.
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

COPY . .
RUN composer dump-autoload --optimize

# ==========================================================================
# STAGE 2 — Build asset frontend Vue/Vite
# ==========================================================================
FROM node:24-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY resources ./resources
COPY public ./public
COPY vite.config.js tailwind.config.js postcss.config.js ./
RUN npm run build

# ==========================================================================
# STAGE 3 — Runtime production Laravel + Nginx + PHP-FPM
# ==========================================================================
# Menggunakan PHP 8.4 karena dependency project saat ini membutuhkan PHP modern.
FROM php:8.4-fpm-alpine AS app

WORKDIR /var/www/html

# Install dependency sistem yang dibutuhkan Laravel, DomPDF, upload file, dan Nginx.
RUN apk add --no-cache \
        bash \
        curl \
        freetype-dev \
        icu-dev \
        jpeg-dev \
        libpng-dev \
        libzip-dev \
        nginx \
        oniguruma-dev \
        supervisor \
        tzdata \
        zip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        exif \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_mysql \
        zip

# Copy source aplikasi dan hasil build dependency.
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

# Copy konfigurasi Docker.
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/php/production.ini /usr/local/etc/php/conf.d/zz-production.ini
COPY docker/supervisor/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint

# Generate manifest package Laravel di image agar autoload provider siap saat container start.
RUN php artisan package:discover --ansi

# Siapkan folder yang harus writable oleh Laravel.
RUN chmod +x /usr/local/bin/docker-entrypoint \
    && mkdir -p \
        storage/app/public \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /run/nginx \
    && chown -R www-data:www-data storage bootstrap/cache public

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["docker-entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
