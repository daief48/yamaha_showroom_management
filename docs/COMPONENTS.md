# Apex Motors — Frontend components & layouts

Stack: Tailwind v4 (`@theme` in `resources/css/app.css`), Alpine, GSAP/ScrollTrigger, Swiper, lucide (`<i data-lucide="name">`), chart.js (admin only).
Entry points: `@vite(['resources/css/app.css','resources/js/app.js'])` (storefront/auth), `resources/js/admin.js` (admin; already imports app.js).

## Layouts
| Layout | Sections / stacks |
|---|---|
| `layouts.app` | `@section('title')`, `meta_description`, `og_image`, `main_class` (default `pt-20`; use `''` for full-bleed hero pages), `@yield('content')`, `@push('head')`, `@push('scripts')` |
| `layouts.auth` | `title`, `content`, optional `panel_eyebrow`, `panel_title_1`, `panel_title_2`, `panel_text` (cinematic side panel) |
| `layouts.admin` | `title`, optional `breadcrumbs` (custom `<ol>`), `content`; sidebar from `config/admin_nav.php` (link shown only if `Route::has()` and `hasPermission()`); notification center reads `notifications` table via View composer |

Partials: `partials.page-hero` (`crumb, eyebrow, title(html), text, image`), `partials.logo`, `partials.flash`.

## Helpers (app/helpers.php, guarded by function_exists)
`asset_url($path, $type='default')`, `setting($key,$default)`, `cart_count()`, `wishlist_count()`, `money($n)` => `৳12,000`.
Settings keys read by layout: `site_name, site_tagline, showroom_address, showroom_phone, showroom_email, opening_hours, whatsapp_number, facebook_url, instagram_url, youtube_url, twitter_url, map_embed_url, established_year`.

## CSS utilities
`.container-x .btn-primary .btn-ghost .btn-dark (+ .btn-sm .btn-lg .btn-block) .glass .glass-strong .card .card-hover .field .label .form-error .eyebrow .display-xl .display-lg .text-outline .text-gradient .reveal .reveal-img .skeleton .noise .bg-grid .hairline .link-underline .admin-card .admin-surface .prose-dark`.
Tokens: `bg-ink-950/900/800/700`, `text-muted`, `text-fg`, `bg-brand-500` (#e10600), `bg-brand-600` (hover), `font-display`, `rounded-card`, `shadow-glow`.

## Blade components (`<x-...>`)
| Component | Props | Notes |
|---|---|---|
| `button` | `variant=primary\|ghost\|dark`, `size=sm\|lg`, `href`, `type`, `icon`, `block` | renders `<a>` when href |
| `input` | `name, label, type, value, hint, required, id` | label + field + error; uses `old()` |
| `textarea` | `name, label, value, rows, required` | |
| `select` | `name, label, options[], value, placeholder, required` | or options in slot |
| `label` / `error` | `for, required` / `name` | |
| `card` | `padding, hover` | |
| `badge` | `color=red\|green\|amber\|blue\|purple\|gray\|white\|solid` | |
| `status-badge` | `status` (string or App\Enums enum), `label` | auto-colors; uses enum `label()/color()` |
| `modal` | `name, title, max, show` | open: `$dispatch('open-modal','name')`; close: `$dispatch('close-modal','name')` |
| `drawer` | `name, title, side=right\|left, width, show` | `$dispatch('open-drawer','name')` |
| `dropdown` | `align, width`; slot `trigger` | |
| `toast` | — | included in layouts; JS `toast('success', 'Saved')` |
| `bike-card` | `bike` (App\Models\Bike), `wishlisted` | links `/bikes/{slug}` |
| `product-card` | `product`, `wishlisted` | links `/parts/{slug}`; add-to-cart button |
| `wishlist-button` | `type=bike\|product, id, active` | |
| `section-heading` | `eyebrow, title(html), text, link, link-label, align` | title uses `data-split` animation |
| `stat-counter` | `value, label, prefix, suffix, decimals` | animates on scroll |
| `rating` | `value, count, size=sm\|md` | partial stars |
| `breadcrumb` | `items` (label => url\|null) | |
| `pagination` | `paginator` | default `links()` view is dark (`vendor.pagination.tailwind-dark`, set in ViewServiceProvider) |
| `skeleton` | `variant=block\|card\|rows, count` | |
| `empty-state` | `icon, title, text, action-label, action-url` | |
| `admin.stat-card` | `label, value, icon, delta, hint, href` | |
| `admin.table` | `headers[]` (`'Label|right'`), `empty, empty-text`; slots `toolbar, footer` | |
| `admin.page-header` | `title, subtitle`; slot `actions` | |
| `admin.form-section` | `title, description` | 2-col grid; `col-span-full` children span both |
| `admin.confirm-delete` | `action, title, text, label, icon-only, method` | button + modal + DELETE form |

## JS API
- `window.toast(type, msg)`; session flash (`success|error|warning|info|status`) auto-toasts.
- `window.api.get/post/put/patch/delete(url, body)` -> JSON (CSRF handled; 401 -> /login; errors toast).
- Declarative: `data-reveal`/`.reveal`, `[data-reveal-group]` (staggers children), `.reveal-img` (wrap an `<img>`), `[data-split]`, `[data-parallax="0.2"]`, `[data-counter="123"]` (+`data-prefix/suffix/decimals`), `[data-magnetic]`, `[data-swiper='{json}']` (inside `[data-swiper-wrap]` with optional `.swiper-pagination`, `.swiper-button-prev/next`; `pagination/navigation/autoplay: true` shortcuts).
- Wishlist: `<button data-wishlist data-type="bike" data-id="1">` POSTs `/wishlist/toggle {type,id}` expecting `{wishlisted:bool,count?:int,message?}`.
- Cart: `<button data-add-to-cart data-type="product" data-id data-qty>` POSTs `/cart/add {id,type,qty}` expecting `{count?,message?}`; then `window.cart.added(count)` opens the drawer. Drawer reads `GET /cart/mini` -> `{items:[{id,name,image,url,qty,price_formatted,line_total_formatted}], subtotal_formatted, count}`.
- `window.refreshIcons()` after injecting `<i data-lucide>` manually (a MutationObserver also handles it). `window.withSkeleton(container, asyncFn)`.
- Admin charts: `<div class="h-72"><canvas data-chart='{"type":"line|bar|doughnut","labels":[],"datasets":[{"label":"Revenue","data":[]}]}'></canvas></div>`, or `buildChart(canvas, cfg)`.
- Disable page transition on a link: `data-no-transition`; on a page: `<body data-no-transition>`.
