FROM php:8.5-fpm-bookworm AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev libicu-dev libzip-dev libfcgi-bin \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip bcmath pcntl \
    && pecl install redis-6.3.0 \
    && docker-php-ext-enable redis \
    && apt-get clean && rm -rf /var/lib/apt/lists/* /tmp/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

ENV APP_ENV=prod \
    APP_DEBUG=0

WORKDIR /app

FROM base AS build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/*

ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress

COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative \
    && composer run-script --no-dev post-install-cmd \
    && php bin/console tailwind:build --minify \
    && php bin/console asset-map:compile \
    && rm -rf var/tailwind \
    && php bin/console cache:clear \
    && php bin/console cache:warmup

FROM base AS app

COPY docker/production/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/production/fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY --chmod=755 docker/production/migrate.sh /usr/local/bin/app-migrate
COPY --chmod=755 docker/production/worker-healthcheck.sh /usr/local/bin/worker-healthcheck

ENV FPM_MAX_CHILDREN=10

COPY --from=build /app /app
RUN mkdir -p /app/var/storage/default \
    && chown -R www-data:www-data /app/var

USER www-data
EXPOSE 9000
CMD ["php-fpm"]

FROM nginxinc/nginx-unprivileged:1.28-alpine AS nginx

COPY docker/production/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/public /app/public

EXPOSE 8080
