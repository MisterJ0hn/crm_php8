# syntax=docker/dockerfile:1

# ---------- Dependencias PHP ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction \
        --ignore-platform-reqs

# ---------- Imagen de la aplicación ----------
FROM php:8.3-fpm-bookworm AS app

ENV TZ=America/Santiago \
    APP_ENV=prod \
    APP_DEBUG=0

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip curl ca-certificates tzdata \
        libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libxml2-dev libonig-dev \
        wkhtmltopdf fontconfig fonts-dejavu fonts-liberation xvfb \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip gd bcmath opcache exif ftp mbstring \
    && ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-pool.conf
RUN mkdir -p /var/lib/php/sessions && chown www-data:www-data /var/lib/php/sessions && chmod 700 /var/lib/php/sessions

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .
RUN touch .env

RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts \
    && mkdir -p var/cache var/log public/build \
    && chown -R www-data:www-data var public/build

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
