<?php

/*
 * Admin sidebar definition. layouts.admin renders an item only when:
 *   - at least one of its `route` names exists (Route::has), and
 *   - the user has `permission` (super_admin bypass handled by User::hasPermission).
 * `route` may be a string or an array of alternatives (first existing wins).
 * `match` = route-name wildcard used to highlight the active item (defaults to route minus ".index" + ".*").
 * `icon` = lucide icon name.
 */
return [
    ['group' => 'Overview', 'items' => [
        ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'route' => 'admin.dashboard', 'permission' => 'dashboard.view', 'match' => 'admin.dashboard'],
        ['label' => 'Reports', 'icon' => 'bar-chart-3', 'route' => 'admin.reports.index', 'permission' => 'reports.view'],
    ]],
    ['group' => 'Showroom', 'items' => [
        ['label' => 'Bikes', 'icon' => 'bike', 'route' => 'admin.bikes.index', 'permission' => 'bikes.manage'],
        ['label' => 'Brands', 'icon' => 'badge-check', 'route' => 'admin.brands.index', 'permission' => 'brands.manage'],
        ['label' => 'Bike Categories', 'icon' => 'layers', 'route' => ['admin.bike-categories.index', 'admin.categories.index'], 'permission' => 'categories.manage'],
        ['label' => 'Bike Bookings', 'icon' => 'calendar-check', 'route' => ['admin.bike-bookings.index', 'admin.bookings.index'], 'permission' => 'bookings.manage', 'badge' => 'bike_bookings'],
    ]],
    ['group' => 'Spare Parts & Stock', 'items' => [
        ['label' => 'Spare Parts', 'icon' => 'cog', 'route' => ['admin.products.index', 'admin.parts.index'], 'permission' => 'parts.manage'],
        ['label' => 'Part Categories', 'icon' => 'folder-tree', 'route' => ['admin.product-categories.index', 'admin.part-categories.index'], 'permission' => 'categories.manage'],
        ['label' => 'Inventory', 'icon' => 'boxes', 'route' => 'admin.inventory.index', 'permission' => 'inventory.manage'],
    ]],
    ['group' => 'Sales', 'items' => [
        ['label' => 'Orders', 'icon' => 'shopping-bag', 'route' => 'admin.orders.index', 'permission' => 'orders.manage', 'badge' => 'orders'],
        ['label' => 'Payments', 'icon' => 'credit-card', 'route' => 'admin.payments.index', 'permission' => 'payments.manage'],
        ['label' => 'Delivery', 'icon' => 'truck', 'route' => 'admin.delivery.index', 'permission' => 'delivery.manage'],
        ['label' => 'Coupons', 'icon' => 'ticket-percent', 'route' => 'admin.coupons.index', 'permission' => 'coupons.manage'],
    ]],
    ['group' => 'Service Center', 'items' => [
        ['label' => 'Services & Packages', 'icon' => 'wrench', 'route' => 'admin.services.index', 'permission' => 'services.manage'],
        ['label' => 'Service Bookings', 'icon' => 'clipboard-list', 'route' => ['admin.service-bookings.index', 'admin.bookings.service.index'], 'permission' => 'bookings.manage', 'badge' => 'service_bookings'],
        ['label' => 'Mechanics', 'icon' => 'hard-hat', 'route' => 'admin.mechanics.index', 'permission' => 'mechanics.manage'],
    ]],
    ['group' => 'Customers', 'items' => [
        ['label' => 'Customers', 'icon' => 'users', 'route' => 'admin.customers.index', 'permission' => 'customers.manage'],
        ['label' => 'Customer Garage', 'icon' => 'warehouse', 'route' => 'admin.garage.index', 'permission' => 'garage.manage'],
        ['label' => 'Reviews', 'icon' => 'star', 'route' => 'admin.reviews.index', 'permission' => 'reviews.manage'],
        ['label' => 'Google Reviews', 'icon' => 'message-square-quote', 'route' => 'admin.google-reviews.index', 'permission' => 'content.manage'],
        ['label' => 'Messages', 'icon' => 'mail', 'route' => 'admin.contact-messages.index', 'permission' => 'content.manage', 'badge' => 'messages'],
    ]],
    ['group' => 'Content', 'items' => [
        ['label' => 'Banners', 'icon' => 'image', 'route' => 'admin.banners.index', 'permission' => 'content.manage'],
        ['label' => 'Videos / Blog', 'icon' => 'video', 'route' => 'admin.videos.index', 'permission' => 'content.manage'],
        ['label' => 'Pages', 'icon' => 'file-text', 'route' => 'admin.pages.index', 'permission' => 'content.manage'],
        ['label' => 'FAQs', 'icon' => 'circle-help', 'route' => 'admin.faqs.index', 'permission' => 'content.manage'],
        ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'admin.notifications.index', 'permission' => 'notifications.manage'],
    ]],
    ['group' => 'System', 'items' => [
        ['label' => 'Users & Roles', 'icon' => 'shield', 'route' => 'admin.users.index', 'permission' => 'users.manage'],
        ['label' => 'Settings', 'icon' => 'settings', 'route' => 'admin.settings.index', 'permission' => 'settings.manage'],
        ['label' => 'Audit Log', 'icon' => 'scroll-text', 'route' => 'admin.audit-logs.index', 'permission' => 'settings.manage'],
    ]],
];
