#!/bin/sh
set -e

cd /var/www/html

# Solo el contenedor php-fpm prepara cache y permisos; los demás servicios lo reutilizan.
if [ "$1" = "php-fpm" ]; then
    mkdir -p var/cache var/log public/build
    php bin/console cache:clear --no-warmup --env="${APP_ENV:-prod}"
    php bin/console cache:warmup --env="${APP_ENV:-prod}"
    chown -R www-data:www-data var public/build
fi

exec "$@"
