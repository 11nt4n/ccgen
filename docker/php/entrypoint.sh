#!/bin/sh
set -eu

if [ "$(id -u)" -eq 0 ]; then
    mkdir -p /var/www/html/storage/logs /var/www/html/storage/framework/cache /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
fi

php /var/www/html/artisan view:clear --no-ansi

exec "$@"
