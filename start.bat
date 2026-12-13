@echo off
rem First run: install, create the database with demo data, then start NOVA on http://127.0.0.1:8000
cd /d "%~dp0"
if not exist vendor call composer install
if not exist .env (
  copy .env.example .env >nul
  php artisan key:generate
)
if not exist database\database.sqlite (
  type nul > database\database.sqlite
  php artisan migrate --seed --force
) else (
  php artisan migrate --force
)
echo Open http://127.0.0.1:8000 and sign in with demo@nova.test / password
php artisan serve
