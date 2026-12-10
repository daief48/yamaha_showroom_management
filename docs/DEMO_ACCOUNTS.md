# Apex Motors - Demo accounts & seed data

All demo accounts use the password **`password`**. They are created only when the app is NOT running in the
`production` environment (`AdminUserSeeder`, `CustomerSeeder`, `DemoActivitySeeder`).
In production, create the first super admin manually (`php artisan tinker`) and change all passwords.

## Staff

| Role | Email | Can do |
|---|---|---|
| Super Admin | admin@apex.test | Everything, incl. settings and staff users |
| Manager | manager@apex.test | All modules except users and settings |
| Sales Executive | sales@apex.test | Bikes, brands, categories, inventory, orders, payments, delivery, coupons, test rides, customers, reviews, reports |
| Workshop Manager | workshop@apex.test | Services, bookings, mechanics, garage, parts, inventory, customers |
| Content Editor | content@apex.test | Banners, pages, FAQs, reviews, brands, categories, notifications |

Admin panel: `/admin` (login at `/login`).

## Customers

| Email | Notes |
|---|---|
| customer@apex.test | Rich demo customer (Sadia Rahman): 3 addresses, 3 garage bikes (Yamaha R15 V3, Honda Dio, Royal Enfield Classic 350), about 8 orders in mixed statuses, service bookings, test rides, a bike booking, reviews, wishlist, unread notifications and 2 items in the cart |
| arif.hossain@example.test, mehedi.hasan@example.test, tasnim.akter@example.test, fahim.ahmed@example.test, nabila.rahman@example.test, sabbir.khan@example.test, rafiq.uddin@example.test, sumaiya.islam@example.test, imran.chowdhury@example.test, jannatul.ferdous@example.test, shakil.mahmud@example.test, nadia.sultana@example.test, tanvir.alam@example.test, moushumi.haque@example.test, kabir.hossain@example.test | 15 further customers, each with an address (Dhaka and other districts) and a garage bike |

## Coupons

| Code | Rule |
|---|---|
| WELCOME10 | 10% off, min order ৳1,000, max discount ৳500, once per customer |
| RIDE500 | Flat ৳500 off, min order ৳5,000, once per customer |
| FESTIVE15 | 15% off - **expired** sample (use it to test the "expired" message) |

## What the seed contains (approximate)

- 10 brands, 7 bike categories, 33 bikes (27 new, 6 pre-owned) with galleries, spec groups, colours and stock
- 26 part categories (7 parents + children), 63 spare parts (5 low or out of stock) with bike compatibility
- 10 services (singles + Basic / Standard / Premium packages), 5 mechanics
- 40 orders over ~6 months in every status (pending to refunded), COD plus gateway-style payments with `tran_id`, refunds, status histories, stock ledger entries
- 33 service bookings in every status with mechanics and histories, 12 test rides, 8 bike bookings
- Reviews (approved and pending), wishlists, notifications, audit logs, contact messages

Re-seeding: `php artisan migrate:fresh --seed`. Catalog, settings and content seeders are idempotent and safe to re-run
(`php artisan db:seed`); `DemoActivitySeeder` skips itself when orders already exist.

## Payments in the demo

Only Cash on Delivery is enabled in Settings. SSLCommerz / bKash / Nagad toggles are off until real sandbox credentials are
entered in Admin > Settings > Payment. Historic gateway-style orders were created through `PaymentManager::markPaid()` with a
simulated "VALID" response (no real transaction).
