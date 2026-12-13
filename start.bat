@echo off
setlocal
title NOVA Finance
cd /d "%~dp0"

echo.
echo  NOVA Finance - local start
echo  ==========================
echo.

rem 1. PHP must be installed. Herd puts php and composer in its own bin folder; a window opened
rem    before Herd was installed does not see it on PATH yet, so look there directly too.
where php >nul 2>nul
if errorlevel 1 (
  for %%d in ("%USERPROFILE%\.config\herd\bin" "%USERPROFILE%\.config\herd-lite\bin") do (
    if exist "%%~d\php.bat" set "PATH=%%~d;%PATH%"
    if exist "%%~d\php.exe" set "PATH=%%~d;%PATH%"
  )
)
where php >nul 2>nul
if errorlevel 1 (
  echo  [X] PHP was not found.
  echo.
  echo      The easiest way to get PHP and Composer on Windows is Laravel Herd:
  echo        https://herd.laravel.com/windows
  echo      Install it, close this window, then run start.bat again.
  echo.
  echo      Or, if you have Docker Desktop:  docker compose up --build
  echo      and open http://localhost:8080
  goto :fail
)

for /f "delims=" %%v in ('php -r "echo PHP_VERSION;"') do set PHPV=%%v
call php -r "exit(version_compare(PHP_VERSION, '8.3.0', '>=') ? 0 : 1);"
if errorlevel 1 (
  echo  [X] PHP %PHPV% is too old. NOVA needs PHP 8.3 or newer.
  goto :fail
)
echo  [OK] PHP %PHPV%

rem 2. Extensions Laravel needs. On Windows these are often switched off in php.ini.
set MISSING=
for %%e in (pdo_sqlite sqlite3 mbstring openssl fileinfo curl zip) do (
  call php -r "exit(extension_loaded('%%e') ? 0 : 1);"
  if errorlevel 1 call set MISSING=%%MISSING%% %%e
)
if defined MISSING (
  echo  [X] These PHP extensions are switched off:%MISSING%
  echo.
  for /f "delims=" %%i in ('php -r "echo php_ini_loaded_file() ?: 'no php.ini loaded';"') do set INI=%%i
  call echo      Open %%INI%% in Notepad and remove the ; in front of
  echo      extension=pdo_sqlite, extension=sqlite3, extension=mbstring,
  echo      extension=openssl, extension=fileinfo, extension=curl and extension=zip
  echo      then save and run start.bat again.
  echo      If no php.ini is loaded, copy php.ini-development to php.ini in the PHP folder first.
  goto :fail
)
echo  [OK] PHP extensions

rem 3. Composer and dependencies
if not exist vendor\autoload.php (
  where composer >nul 2>nul
  if errorlevel 1 (
    echo  [X] Composer was not found. Install it from https://getcomposer.org/Composer-Setup.exe
    echo      ^(Laravel Herd includes it^), then run start.bat again.
    goto :fail
  )
  echo  [..] Installing dependencies, this takes a minute the first time...
  call composer install --no-interaction
  if errorlevel 1 goto :fail
)
echo  [OK] Dependencies

rem 4. Settings and database
if not exist .env copy .env.example .env >nul
rem An earlier, interrupted run can leave .env without a key, so check the key itself.
findstr /r /c:"^APP_KEY=base64:" .env >nul
if errorlevel 1 (
  call php artisan key:generate --force --no-interaction
  if errorlevel 1 goto :fail
)
if not exist database\database.sqlite (
  type nul > database\database.sqlite
  call php artisan migrate --seed --force
) else (
  call php artisan migrate --force
)
if errorlevel 1 goto :fail
echo  [OK] Database ready

echo.
echo  Opening http://127.0.0.1:8000  -  sign in with demo@nova.test / password
echo  Keep this window open while you use NOVA. Press Ctrl+C to stop.
echo.
start "" http://127.0.0.1:8000
call php artisan serve
goto :eof

:fail
echo.
echo  NOVA did not start. Fix the item marked [X] above, then run start.bat again.
echo.
pause
exit /b 1
