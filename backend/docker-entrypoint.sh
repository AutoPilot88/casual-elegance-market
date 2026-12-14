#!/bin/sh
set -e
cd /var/www/backend

[ -d vendor ] || composer install --no-interaction --prefer-dist
[ -L public/storage ] || php artisan storage:link
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec "$@"
