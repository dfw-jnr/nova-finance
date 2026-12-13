#!/bin/sh
set -e
cd /var/www/html
[ -f .env ] || cp .env.example .env
if [ "$DB_CONNECTION" = "sqlite" ] && [ ! -f "$DB_DATABASE" ]; then
    touch "$DB_DATABASE"
fi
# Keep one app key in the data volume so sessions survive container rebuilds.
if [ -z "$APP_KEY" ]; then
    [ -s database/data/app.key ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > database/data/app.key
    APP_KEY="$(cat database/data/app.key)"
    export APP_KEY
fi
php artisan migrate --force
if [ "${SEED_DEMO:-0}" = "1" ] && [ "$(php artisan tinker --execute 'echo App\Models\User::count();')" = "0" ]; then
    php artisan db:seed --force
fi
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache database
# Run due recurring items once at start; a cron or `schedule:work` keeps it going.
php artisan nova:recurring || true
exec "$@"
