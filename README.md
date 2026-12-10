# Apex Motors — Motorcycle Showroom Management & E-commerce

Laravel 12 · PHP 8.2 · MySQL · Blade · Tailwind v4 · Alpine · GSAP · Swiper · Lucide · Chart.js

## Run locally (XAMPP on Windows)
1. Start MySQL: `E:\xamp\mysql\bin\mysqld.exe --console` (or the XAMPP control panel).
2. `php artisan migrate:fresh --seed` (db `bike_showroom`, root, no password — see `.env`).
3. `php artisan storage:link` (once), `npm run build` (or `npm run dev`).
4. `php artisan serve`, and in another terminal `php artisan queue:work` (emails/broadcasts run on the DB queue).
5. Tests: `php artisan test` (sqlite in-memory).

Demo logins (password `password`): see [docs/DEMO_ACCOUNTS.md](docs/DEMO_ACCOUNTS.md) — `admin@apex.test`, `customer@apex.test`, etc.

## Payments
COD works out of the box. For SSLCommerz (card, bKash, Nagad): Admin → Settings → Payment, enter store id/password, enable the methods.
A payment is only marked paid after the SSLCommerz validation API confirms status, amount, currency and transaction id.

## Docs
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — contract, schema notes
- [docs/COMPONENTS.md](docs/COMPONENTS.md) — Blade components and JS API
"# yamaha_showroom_management" 
