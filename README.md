# Harvesta

[![CI](https://github.com/mexiesclairesbago369-ux/Harvesta/actions/workflows/ci.yml/badge.svg)](https://github.com/mexiesclairesbago369-ux/Harvesta/actions/workflows/ci.yml)

Inventory and sales management for an agricultural supply store: fertilizers, seeds, agrochemicals, animal feeds, and tools and equipment.

Staff manage products and stock, receive deliveries from suppliers, sell at a point-of-sale screen (cash, GCash or **utang**, store credit for registered farmers), collect utang payments, and see sales, profit and stock at a glance on an analytics dashboard.

![Dashboard](docs/screenshots/dashboard.png)

## Features

**Point of sale**
- Instant product search (name, SKU, brand), category chips, and Enter to add the first result.
- Cart with quantity steppers capped at stock, a discount and a large running total.
- Payment by cash (live change), GCash (reference number) or utang. For utang, pick the customer to see their balance, remaining limit and overdue status; a sale over the limit is blocked before it reaches the server.
- Printable receipt as an 80 mm thermal slip or on A4.
- The server re-validates every sale under row locks, so the client cart is never trusted and two cashiers can't sell the last sack twice.

**Inventory**
- Products with SKU, unit (sack, bag, kg, liter, bottle, pack, piece), unit size, cost and selling price, and a reorder level.
- Deliveries from suppliers raise stock and update the cost price. They can't be edited after saving.
- Stock adjustments with a reason (damaged, expired, count correction, returned to supplier).
- A stock card per product, built from an append-only ledger: every stock change is one row with the balance after it.
- A low-stock list with a "Receive delivery" shortcut.

**Utang (store credit)**
- The balance is derived from utang sales and payments, never stored.
- Each customer has a credit limit, changed by admins only, and a due date per sale (90 days by default, "until harvest").
- Pay utang by cash or GCash. Payments go to the oldest sales first, which drives overdue status and the aging buckets (current, 1–30, 31–60, 61–90 and over 90 days).
- A printable statement of account with a running balance.

**Analytics and reports** (admin)
- **KPIs:** sales today and this month, gross profit, utang outstanding, inventory value at cost, low and out-of-stock counts.
- **Charts:** 12-month sales and profit (planting-season peaks show up here), 30-day daily sales, sales by category, top 10 products and payment mix. Each chart has a "View as table" fallback.
- **Printable reports:** sales by date range (cost, profit, payment-type totals), inventory, stock card, and utang aging.

**Accounts and roles**
- **Admin (owner):** everything.
- **Cashier:** POS, sales, customers and utang, read-only products.
- An admin can't deactivate or demote themselves, and the last active admin is protected.
- A deactivated user is signed out on their next request.

| | |
|---|---|
| ![Point of sale](docs/screenshots/pos.png) | ![Customer with utang](docs/screenshots/customer-utang.png) |
| ![Sales report](docs/screenshots/report-sales.png) | ![Utang list](docs/screenshots/utang.png) |
| ![Products](docs/screenshots/products.png) | ![Receipt](docs/screenshots/receipt.png) |

The POS on a phone, and the sign-in page:

<img src="docs/screenshots/pos-phone.png" alt="Point of sale on a phone" width="260"> <img src="docs/screenshots/login.png" alt="Sign in" width="560">

## Tech stack

| Layer | Choice |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Database | MySQL 8 for the app, SQLite in-memory for tests |
| Frontend | Blade, Tailwind CSS 4 (Vite) and Alpine.js |
| Charts | Chart.js |
| Icons and fonts | Blade Heroicons; self-hosted Bricolage Grotesque and Figtree |
| Quality | PHPUnit, Laravel Pint, and GitHub Actions running tests, Pint and the build on every push |

There is no admin template, UI kit or POS package. Data access is Eloquent only: models, relationships and query scopes, with no hand-written SQL.

## Getting started (Windows and Laragon)

**Requirements:** [Laragon](https://laragon.org) (or any PHP 8.3+ with the `bcmath`, `mbstring`, `pdo_mysql` and `pdo_sqlite` extensions), MySQL 8, Composer 2 and Node 20+.

1. Start Laragon, so that MySQL is running on `127.0.0.1:3306` as user `root` with no password.
2. Clone and install:
   ```powershell
   git clone https://github.com/mexiesclairesbago369-ux/Harvesta.git
   cd Harvesta
   composer install
   npm install            # use: npm install --include=dev   if NODE_ENV=production is set globally
   copy .env.example .env
   php artisan key:generate
   ```
3. Create the database:
   ```powershell
   & "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe" -uroot -e "CREATE DATABASE harvesta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```
   Adjust the MySQL folder to your Laragon version, or create the database with HeidiSQL from the Laragon menu.
4. Migrate and seed the demo data (about a minute and a half):
   ```powershell
   php artisan migrate:fresh --seed
   ```
5. Build the assets and serve:
   ```powershell
   npm run build
   php artisan serve
   ```
   Open http://127.0.0.1:8000. With Laragon's auto virtual hosts you can use http://harvesta.test instead.

### Demo accounts

| Role | Email | Password | Lands on |
|---|---|---|---|
| Admin | `admin@harvesta.test` | `password` | Dashboard |
| Cashier | `cashier@harvesta.test` | `password` | Point of sale |

The demo data covers six months of realistic activity, all built through the same services the app uses, so the stock ledger and the utang balances are consistent:
- 66 products and 8 suppliers
- 40 farmer customers
- about 2,000 sales with planting-season peaks in Jun–Jul and Nov–Dec
- deliveries, adjustments and two voided sales
- overdue utang, and low and out-of-stock items

Dates are relative to the day you seed. Demo seeders run only when `APP_ENV` is `local` or `testing`, and refuse in production.

For a guided tour with the expected results, see **[DEMO.md](DEMO.md)**.

### Settings

In `.env`, read through `config/harvesta.php`:

| Key | Default | Meaning |
|---|---|---|
| `APP_NAME` | `Harvesta` | The product name everywhere in the UI |
| `HARVESTA_CREDIT_DAYS` | `90` | Days until an utang sale is due |
| `HARVESTA_DEFAULT_CREDIT_LIMIT` | `10000` | Credit limit for new customers (₱) |

The timezone is `Asia/Manila` and the currency is the Philippine peso.

## How it works

- **One writer for stock.** `InventoryService::recordMovement()` is the only code that changes `stock_on_hand`. It runs inside a transaction with the product row locked, refuses to go below zero, and writes a `stock_movements` row with `balance_after`. Deliveries, adjustments, sales and voids all go through it, and ledger rows can't be edited or deleted.
- **Sales.** `SaleService::checkout()` locks the products, checks stock and active status, snapshots each line's price and cost (so past sales and profit stay right after a price change), applies the discount, and enforces the payment rules. For utang it also locks the customer and checks the credit limit.
- **Voids (admin).** A voided sale returns its stock with `sale_void` movements and stays visible, marked Voided. It is excluded from every total, chart, report and utang balance. An utang sale that payments already cover can't be voided.
- **Utang.** `CreditService` derives balances, records payments under a customer lock, and applies payments to the oldest sales first. That gives overdue status, the aging buckets and the statement.
- **Thin controllers.** Each controller validates with a FormRequest, authorizes with a Policy, calls a service and returns a view or redirect. Services throw domain exceptions with plain-English messages, which are shown to the user as they are.

## Project structure

```
app/
  Enums/              Role, unit, payment type and method, sale status, movement type, adjustment reason
  Services/           InventoryService, SaleService, CreditService, UserAccountService  (all business rules)
  Queries/            DashboardMetrics, SalesReport, InventoryReport  (analytics, Eloquent + collections)
  Http/Controllers/   Thin controllers
  Http/Requests/      Validation with plain-English messages
  Policies/           Who may do what
  Models/             Eloquent models and query scopes (lowStock, completed, withCreditTotals, ...)
resources/
  views/components/   Button, field, select, card, stat tile, table, status badge, money, confirm dialog, ...
  views/              Pages by area: pos, sales, products, deliveries, customers, utang, reports, ...
  css/app.css         Design tokens (Tailwind 4 @theme) and print styles
database/seeders/     CategorySeeder (every environment) and the demo seeders (local and testing only)
tests/Feature/        Feature tests by area
```

## Testing

```powershell
php artisan test        # SQLite in memory; does not touch your MySQL data
vendor/bin/pint --test  # code style
npm run build           # production assets
```

The suite covers every business rule: stock never below zero, the ledger matching stock, deliveries updating cost, the last item not sold twice, price snapshots, discount bounds, cash, GCash and utang rules, credit limit refusal, voids, utang payments, aging buckets, analytics totals, and role access. GitHub Actions runs the same checks on every push.

## Troubleshooting

| Problem | Fix |
|---|---|
| `SQLSTATE[HY000] [2002]` when migrating | MySQL isn't running. Start Laragon, then **Start All**. |
| `Unknown database 'harvesta'` | Create it (step 3). |
| Unstyled pages or `Vite manifest not found` | Run `npm run build`, or keep `npm run dev` running. |
| `npm run build` can't find `vite` | `NODE_ENV=production` is set globally. Run `npm install --include=dev`. |
| `Call to undefined function bcadd()` | Enable the `bcmath` extension in `php.ini` (Laragon: Menu, PHP, Extensions). |
| Demo seeding refuses to run | It runs only when `APP_ENV` is `local` or `testing`. |
| Signed out right after signing in | The account was deactivated. Ask an admin to reactivate it. |
