#!/usr/bin/env sh
# First run: install, create the database with demo data, then start NOVA on http://127.0.0.1:8000
set -e
cd "$(dirname "$0")"
[ -d vendor ] || composer install
[ -f .env ] || { cp .env.example .env; php artisan key:generate; }
if [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite
  php artisan migrate --seed --force
else
  php artisan migrate --force
fi
echo "Open http://127.0.0.1:8000 and sign in with demo@nova.test / password"
php artisan serve
