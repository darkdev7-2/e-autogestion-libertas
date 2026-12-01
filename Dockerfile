# syntax=docker/dockerfile:1
FROM composer:2 AS composer-bin

FROM php:8.4-cli-bookworm
WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpng-dev libgmp-dev libzip-dev unzip \
    && docker-php-ext-install -j"$(nproc)" gd gmp pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-plugins --no-autoloader --prefer-dist --no-interaction --no-progress --no-ansi

COPY . ./
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --no-scripts --no-plugins --optimize --no-interaction --no-ansi

COPY docker/preview-fixtures.php /app/preview/demo.php
COPY --chmod=755 docker/dev-entrypoint.sh /usr/local/bin/libertas-preview
EXPOSE 8000
ENTRYPOINT ["/usr/local/bin/libertas-preview"]
