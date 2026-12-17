# syntax=docker/dockerfile:1
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader

FROM php:8.3-fpm-alpine AS app
RUN apk add --no-cache icu-libs libpng libjpeg-turbo freetype \
 && apk add --no-cache --virtual .build icu-dev libpng-dev libjpeg-turbo-dev freetype-dev $PHPIZE_DEPS \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql intl gd opcache \
 && apk del .build
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-foodloop.ini
WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY . .
ENV APP_ENV=prod APP_DEBUG=0
RUN mkdir -p var/cache var/log var/uploads public/uploads \
 && php bin/console cache:warmup --env=prod --no-debug || true \
 && chown -R www-data:www-data var public/uploads
USER www-data
HEALTHCHECK --interval=30s --timeout=5s CMD php -r 'exit(@fsockopen("127.0.0.1", 9000) ? 0 : 1);'
EXPOSE 9000
