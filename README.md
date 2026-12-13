# NOVA Finance

[![CI](https://github.com/dfw-jnr/nova-finance/actions/workflows/ci.yml/badge.svg)](https://github.com/dfw-jnr/nova-finance/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777bb4)
![Laravel](https://img.shields.io/badge/Laravel-13-ff2d20)
![License](https://img.shields.io/badge/license-MIT-green)

A personal finance app that answers one question: **how much can I safely spend this month?**
Built with Laravel 13 and installable on your phone as a Progressive Web App.

![Dashboard](docs/dashboard.png)

## Features

- **Safe to Spend.** Takes your spendable balance, adds income still due this month, then subtracts bills still due, what is left in your budgets and your savings-goal contributions. It shows the result as a daily allowance, and a "How is this worked out?" panel shows every line.
- **30-day cash-flow forecast** projected from your recurring income and bills.
- **Accounts and transfers.** Cash, bank, savings and credit accounts. A transfer is stored as two linked rows, so net worth never changes and deleting one side deletes both.
- **Recurring income and bills.** Daily, weekly, monthly or yearly, every N periods. A rule set for the 31st lands on 28 Feb and goes back to 31 Mar. Processing is idempotent: it runs from a daily scheduled command and when the dashboard opens, and never records the same bill twice.
- **Monthly budgets** per category with warning and over-budget states.
- **Savings goals** with a progress ring and how much to put aside each month to hit the date.
- **Financial calendar** showing recorded and upcoming (planned) items.
- **CSV bank-statement import.** Handles comma or semicolon files, amount or debit/credit columns, and several date formats. You see a preview first, and duplicates (inside the file or already imported) are detected by hash and skipped.
- **Receipt scanning.** Text recognition runs in the browser with Tesseract.js, so the photo never leaves the device. The server picks out the merchant, date and total and pre-fills a new expense.
- **CSV export** protected against spreadsheet formula injection.
- **PWA.** Installable, with a service worker that keeps the last-seen pages available offline.

| Calendar | Goals | Mobile |
|---|---|---|
| ![Calendar](docs/calendar.png) | ![Goals](docs/goals.png) | ![Mobile](docs/mobile.png) |

## Engineering notes

- **Money is integer cents** everywhere (`App\Support\Money`). Input like `12,50`, `1.234,50`, `1,234.50` or `(4.20)` is parsed safely.
- **Every record is owned by a user.** Policies (`OwnedPolicy`) guard every route that takes a model, and an `owned()` validation rule stops anyone posting into another user's account or category. Tests check this isolation.
- **Security basics:** rate-limited login, session regeneration, CSRF on every form, escaped `LIKE` search, and passwords that need letters and numbers.
- **No front-end build step.** Blade and plain CSS, with Chart.js vendored, so `composer install` is all you need.
- **48 PHPUnit tests** (feature and unit) covering auth, data isolation, transfers, recurring dates, the Safe to Spend maths, CSV import, receipt parsing and money parsing. Pint runs in CI.

## Run it

**Quick start on Windows:** install [Laravel Herd](https://herd.laravel.com/windows) (one installer that gives you PHP 8.3+ and Composer), then double-click `start.bat`. It checks PHP, its extensions and Composer, tells you exactly what to fix if something is missing, and opens the app in your browser.

**Quick start on macOS/Linux (PHP 8.3+ and Composer):**

```bash
./start.sh
```

This installs dependencies, creates a SQLite database with three months of demo data and serves the app at http://127.0.0.1:8000.
Sign in with **demo@nova.test / password**.

**Docker:**

```bash
docker compose up --build    # http://localhost:8080
```

**Manually:**

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Recurring items are recorded by `php artisan nova:recurring`, which the scheduler runs daily at 00:05 (`php artisan schedule:work`, or a cron entry for `schedule:run`).

## Tests

```bash
php artisan test
vendor/bin/pint --test
```

## Project layout

```
app/Services/FinanceSummary.php     Balances, Safe to Spend, forecast, budget progress
app/Services/RecurringProcessor.php Records due recurring items (idempotent)
app/Services/CsvImporter.php        Statement preview, duplicate detection, import
app/Services/ReceiptParser.php      Merchant, date and total from OCR text
app/Support/Money.php               Cents parsing and formatting
app/Policies/                       Per-user ownership checks
public/sw.js                        Service worker (offline support)
```

## License

MIT
