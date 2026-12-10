# Apex Motors — Architecture Contract (READ FIRST, all agents)

Laravel 12 / PHP 8.2 / MySQL (db `bike_showroom`, root, no password, XAMPP MariaDB 10.4 — start with
`E:\xamp\mysql\bin\mysqld.exe --console` if not running). Blade + Tailwind v4 (vite) + Alpine + GSAP + Swiper + lucide + chart.js.
Queue = database. Currency BDT (৳), store money as DECIMAL(12,2). Project root: `d:\Jubair Islam Daief\Bike showroom`.

## Rules for parallel work
- Only touch files you own (see ownership). If you need a change elsewhere, make the smallest additive change and report it.
- Never run `migrate:fresh` against the DB while others work unless you own schema; use `php artisan migrate` and `php artisan test` (tests use sqlite in-memory via phpunit.xml — do NOT change DB for tests to MySQL).
- Each controller: thin; business logic in `app/Services/*`. Validation in `app/Http/Requests/**` Form Requests. Authorization via Policies/`can:` middleware.
- Namespaces: `App\Http\Controllers\Storefront\*`, `...\Customer\*`, `...\Admin\*`, `...\Auth\*`. Models flat in `App\Models`. Enums in `App\Enums`.
- No dead links, every button works, every form validated server-side. No fake data in workflows (seeders ok).
- Run `php artisan route:list` and `php artisan view:cache`-style checks (render pages with feature tests) before reporting done.

## Route files (loaded from routes/web.php; each agent owns its own)
routes/modules/auth.php, storefront.php (home, bikes, compare, wishlist, test ride, static pages), shop.php (parts, cart, checkout, orders, payments),
service.php (service center/packages/book), customer.php (dashboard, profile, addresses, garage, reviews), admin_catalog.php, admin_ops.php, admin_system.php.
Admin routes: prefix `admin`, name `admin.`, middleware `['auth','admin']` (+ `permission:slug` per module).

## Roles & permissions
Tables `roles`, `permissions`, `permission_role`, `users.role_id`. Roles: super_admin (all), manager, sales, workshop, content, customer.
Permission slugs: `dashboard.view bikes.manage brands.manage categories.manage parts.manage inventory.manage orders.manage services.manage
bookings.manage mechanics.manage testrides.manage customers.manage garage.manage reviews.manage coupons.manage payments.manage
delivery.manage reports.view content.manage users.manage notifications.manage settings.manage`.
`User::hasPermission($slug)`, `User::isAdmin()` (role != customer), middleware aliases `admin`, `permission`. Super admin bypasses. Gate::before wired.

## Enums (App\Enums, string-backed, each with label() and color())
OrderStatus: pending, confirmed, processing, shipped, delivered, cancelled, refunded
PaymentStatus: unpaid, pending, paid, failed, refunded, partially_refunded
PaymentMethod: cod, sslcommerz, bkash, nagad
ServiceStatus: received, in_progress, quality_check, completed, delivered, cancelled
BookingStatus (bike booking/test ride/service appointment pre-confirm): pending, confirmed, rejected, completed, cancelled
BikeCondition: new, used.   InventoryType: purchase, sale, adjustment, return, reservation_release.

## Tables (migrations owned by schema agent; names exact)
users(+phone, role_id, avatar, is_active, last_login_at), roles, permissions, permission_role, brands(name,slug,logo,country,description,is_active),
bike_categories, bikes(brand_id,bike_category_id,name,slug,model_year,condition,price,discount_price,stock,sku,engine_cc,mileage,transmission,fuel_type,
power,torque,top_speed,weight,colors json,description,thumbnail,is_featured,is_active,views,used_km,owner_count,reg_year), bike_images, bike_specifications(bike_id,group,key,value,sort),
product_categories(parent_id), products(sku unique,product_category_id,brand_id,name,slug,price,discount_price,stock,low_stock_threshold,weight,description,thumbnail,is_featured,is_active),
product_images, bike_compatibilities(product_id,bike_id), carts(user_id|session_id), cart_items, orders(order_no,user_id,address snapshot cols,subtotal,discount,delivery_charge,total,
coupon_id,coupon_code,status,payment_status,payment_method,delivery_zone,tracking_no,notes,placed_at,*_at timestamps), order_items(order_id,orderable_type/id or product_id,name,sku,price,qty,total),
order_status_histories, payments(order_id,method,amount,status,tran_id,val_id,gateway_response json,verified_at,refunded_amount), refunds,
services(name,slug,category,description,base_price,duration_minutes,is_package,includes json,is_active), service_categories,
service_bookings(booking_no,user_id,service_id,customer_bike_id,mechanic_id,scheduled_date,time_slot,status(BookingStatus),service_status(ServiceStatus),estimated_cost,final_cost,notes,progress_notes),
service_status_histories, test_ride_bookings(user_id,bike_id,name,phone,preferred_date,time_slot,status,notes), bike_bookings(booking_no,user_id,bike_id,color,amount_paid,status,notes),
customer_bikes(user_id,brand,model,year,reg_no,color,odometer,notes,image), mechanics(name,phone,email,specialty,is_active),
inventory_transactions(inventoriable_type/id,type,quantity,balance_after,reference,note,user_id), coupons(code,type percent|fixed,value,min_order,max_discount,usage_limit,used_count,starts_at,expires_at,is_active),
reviews(user_id,reviewable_type/id,rating,title,body,is_approved), wishlists(user_id,wishable_type/id), addresses(user_id,label,name,phone,address_line,city,district,postcode,is_default),
notifications (custom table: user_id,type,title,body,url,read_at,data json — plus Laravel `jobs`), settings(key,value,group), banners(title,subtitle,image,cta_text,cta_url,sort,is_active),
pages(slug,title,body) & faqs(question,answer,sort,is_active), audit_logs(user_id,action,subject_type,subject_id,changes json,ip), contact_messages.

## Services (app/Services) — owner in parens
CartService, CheckoutService (DB transaction + lockForUpdate stock decrement + InventoryService), InventoryService, CouponService, DeliveryService (Dhaka vs outside charges from settings),
Payment\PaymentManager + Payment\SslCommerzGateway (+bKash/Nagad via SSLCommerz gateway selection; server-side validation API verify; never mark paid from redirect params alone),
InvoiceService (dompdf), NotificationService (queued Laravel jobs/DB notifications), AuditLogger, EmiCalculator, ReportService, SettingsService (`setting('key',default)` helper).

## Frontend design system (owner: frontend-foundation agent)
Layouts: `layouts.app` (storefront), `layouts.admin`, `layouts.auth`. Slots `@yield('content')`, `@stack('scripts')`, `@section('title')`.
Blade components in resources/views/components (anonymous, `<x-...>`): button, input, select, textarea, label, error, card, badge, modal, drawer, toast, dropdown, bike-card, product-card,
section-heading, stat-counter, rating, breadcrumb, pagination (custom tailwind view), skeleton, empty-state, status-badge, admin.stat-card, admin.table, admin.page-header, admin.form-section.
Tokens (tailwind @theme): bg `#0a0a0b` (ink-950) / `#111114` / `#18181c` surfaces, text `#f5f5f5`, muted `#9a9aa5`, accent racing red `#e10600` (brand-500), hover `#ff2a1f`; fonts Space Grotesk/Sora headings + Inter body (bundle via fontsource or Google link);
radius 14px cards, glass = `bg-white/5 backdrop-blur border border-white/10`. Utility classes: `.container-x`, `.btn-primary`, `.btn-ghost`, `.glass`, `.reveal` (data-animate for GSAP/ScrollTrigger), `.skeleton`.
JS: resources/js/app.js boots Alpine, lucide (`data-lucide`), GSAP+ScrollTrigger, Swiper, `window.toast(type,msg)`, flash-session toasts, counters, parallax, page transitions; respects prefers-reduced-motion. resources/js/admin.js for chart.js dashboards.
Flash messages: `session('success')`/`session('error')` auto-toast. Cart badge via `cart_count()` helper. Wishlist toggles via fetch → JSON.
Images: public/images/* (bikes, parts, hero). Use `asset_url($path)` helper that falls back to a placeholder SVG when file missing; uploads go to `storage/app/public` (php artisan storage:link) through `App\Services\ImageUploader` (validates mime/size, random names).

## Schema notes (final, from database/auth agent) — deviations/additions vs. the contract
Migrations: `0001_01_00_000000` roles/permissions, default users migration (modified), `2025_01_01_0001xx..0005xx` catalog / customer / commerce / service / system. `migrate:fresh --seed` works on MySQL; sqlite-safe (fulltext only on mysql).
- **users**: + `phone`, `role_id` (nullable FK roles, nullOnDelete), `avatar`, `is_active` (bool, default 1), `last_login_at`, **softDeletes**. User helpers: `role`, `hasPermission($slug)`, `isAdmin()` (role set and != customer), `isSuperAdmin()`, `isCustomer()`, `hasRole(...$slugs)`, `initials`, `avatar_url` (nullable), `notifications()` / `unreadNotifications()` (custom Notification model, NOT Laravel DatabaseNotification).
- **roles**(name, slug, description); **permissions**(name, slug, group); **permission_role**(permission_id, role_id).
- **bike_categories / product_categories / service_categories**: have `icon`, `image` (not service_categories), `description`, `sort`, `is_active`. **service_categories** is new (name, slug, icon, sort, is_active); `services` has nullable `service_category_id` AND the contract's string `category`, plus `image`.
- **bikes / products**: softDeletes. `products` also has `views`. Bikes `condition` stored as string ('new'|'used'), cast to `BikeCondition`. Bike `sku` is nullable-unique. `colors` json array of names.
- **bike_images / product_images**: (bike_id|product_id, `path`, `alt`, `sort`). **bike_compatibilities**: (id, product_id, bike_id) unique pair; no model — use `Product::compatibleBikes()` / `Bike::compatibleProducts()`.
- **carts**(user_id nullable, session_id nullable); **cart_items**(cart_id, product_id, `quantity`, `unit_price`; unique cart+product). Only parts (products) go in the cart.
- **orders**: address snapshot columns = `name, email, phone, address_line, city, district, postcode`. `order_no` route key (`Order::generateOrderNo()` => `APX-YYYYMMDD-XXXXXX`). status/payment_status/payment_method cast to enums. Timestamps: placed_at, confirmed_at, shipped_at, delivered_at, cancelled_at.
- **order_items**: `order_id, product_id (nullable FK, nullOnDelete), orderable_type/id (nullable morph), name, sku, price, qty, total`. Use `product_id` for parts.
- **order_status_histories**(order_id, status, note, user_id); **payments**(…contract…, tran_id unique nullable, timestamps); **refunds**(order_id, payment_id?, amount, reason, status, processed_by, refunded_at).
- **service_bookings**: `status` = BookingStatus (default pending), `service_status` = ServiceStatus (default received); `booking_no` route key (`ServiceBooking::generateBookingNo()` => `SVC-…`); user/service required, customer_bike/mechanic nullable. **service_status_histories**(service_booking_id, status, note, user_id).
- **test_ride_bookings**: `user_id` nullable (guests allowed). **bike_bookings**: `booking_no` (`BikeBooking::generateBookingNo()` => `BKG-…`), amount_paid default 0.
- **inventory_transactions**: morph `inventoriable` (Bike|Product), `type` = InventoryType, `quantity` (signed int), `balance_after`.
- **notifications**: custom (id bigint, user_id, type, title, body, url, data json, read_at). **settings**(key unique, value text, group). **audit_logs** has timestamps + nullableMorphs subject.
- **contact_messages**(name, email, phone, subject, message, read_at).
- **Morph map** (AppServiceProvider): `bike` => Bike, `product` => Product. Store `reviewable_type`/`wishable_type`/`inventoriable_type` as `'bike'`/`'product'` (Eloquent does this automatically via relations).
- **Slugs**: models with `GeneratesSlug` (Brand, BikeCategory, Bike, ProductCategory, Product, Service, ServiceCategory) auto-fill unique `slug` from `name` and use slug as route key. `Page` also routes by slug; Order/ServiceBooking/BikeBooking route by their `*_no`.
- **Shared traits**: `HasPricing` (final_price, has_discount, discount_percent, savings), `GeneratesSlug`, `Auditable` (logs created/updated/deleted to audit_logs).
- **Model accessors**: Bike/Product `thumbnail_url, in_stock, average_rating`; Product `is_low_stock`, scope `lowStock`; Bike scopes `active featured inStock new used search`, accessor `is_used, full_name`; Product scopes `active featured inStock lowStock search`; relations Bike `brand category images specifications compatibleProducts reviews approvedReviews wishlists inventoryTransactions testRideBookings bookings`; Product `category brand images compatibleBikes reviews approvedReviews wishlists inventoryTransactions`.
- **Enum color() keys**: gray, yellow, blue, indigo, purple, green, red, orange, teal. Every enum also has static `options()` (value=>label) and `values()` (HasOptions trait).
- **Helpers** (app/helpers.php): `setting($key,$default)`, `cart_count()`, `asset_url($path,$type=null)`, `money($n,$decimals=0)` (BD digit grouping, `৳`). Services: `SettingsService` (get/set/setMany/flush, cached), `AuditLogger::log($action,$subject,$changes)`, `ImageUploader::store($file,$dir,$replace)`/`delete($path)`.
- **Auth**: routes `login` (GET/POST), `register`, `logout` (POST), `password.request|email|reset|update`. Role redirect via `LoginController::homeFor($user)` (`admin.dashboard` / `customer.dashboard`, fallback `/`). Middleware aliases `admin`, `permission:slug[,slug2]` (ANY-of). Gate::before: super admin passes all; slugs like `orders.manage` work as `can:orders.manage`. Policies (App\Policies): Order, Address, CustomerBike, ServiceBooking, BikeBooking, TestRideBooking, Review, Notification (owner or `*.manage` permission; OrderPolicy: customers read-only).
- **Seeders**: `RolePermissionSeeder` (22 permissions, 6 roles, idempotent), `AdminUserSeeder`; `DatabaseSeeder` has a marked place to add more. Demo accounts (password `password`): admin@apex.test (super_admin), manager@, sales@, workshop@, content@, customer@apex.test.
- **Tests**: `tests/TestCase.php` now calls `$this->withoutVite()` in setUp (no built assets needed).
