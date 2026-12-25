# syntax=docker/dockerfile:1

FROM composer:2 AS composer-bin

FROM php:8.4-cli-bookworm AS application
WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && docker-php-ext-install -j"$(nproc)" pcntl pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction --no-progress --no-autoloader --no-scripts

COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-interaction

FROM node:22-bookworm-slim AS assets
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY resources resources
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY --from=application /app/vendor/tightenco/ziggy/ vendor/tightenco/ziggy/
COPY --from=application /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views/ vendor/laravel/framework/src/Illuminate/Pagination/resources/views/
RUN VITE_APP_NAME="E-Auto Gestion" npm run build

FROM application AS demo
COPY --from=assets /app/public/build public/build
COPY --chmod=755 docker/dev-entrypoint.sh /usr/local/bin/autosur-dev

EXPOSE 8000
ENTRYPOINT ["autosur-dev"]
