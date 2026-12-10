FROM php:8.3-fpm-alpine

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# tzdata: crond w usłudze `cron` liczy harmonogram w strefie z TZ (Europe/Warsaw), a nie w UTC.
RUN apk add --no-cache postgresql-dev tzdata \
    && docker-php-ext-install pdo pdo_pgsql

COPY docker/php/security.ini /usr/local/etc/php/conf.d/zz-security.ini

WORKDIR /app