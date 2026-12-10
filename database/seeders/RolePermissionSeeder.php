<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /** slug => [name, group] */
    public const PERMISSIONS = [
        'dashboard.view' => ['View dashboard', 'General'],
        'bikes.manage' => ['Manage bikes', 'Catalog'],
        'brands.manage' => ['Manage brands', 'Catalog'],
        'categories.manage' => ['Manage categories', 'Catalog'],
        'parts.manage' => ['Manage spare parts', 'Catalog'],
        'inventory.manage' => ['Manage inventory', 'Catalog'],
        'orders.manage' => ['Manage orders', 'Sales'],
        'payments.manage' => ['Manage payments & refunds', 'Sales'],
        'delivery.manage' => ['Manage delivery', 'Sales'],
        'coupons.manage' => ['Manage coupons', 'Sales'],
        'testrides.manage' => ['Manage test rides & bike bookings', 'Sales'],
        'services.manage' => ['Manage services', 'Workshop'],
        'bookings.manage' => ['Manage service bookings', 'Workshop'],
        'mechanics.manage' => ['Manage mechanics', 'Workshop'],
        'garage.manage' => ['Manage customer garage', 'Workshop'],
        'customers.manage' => ['Manage customers', 'Customers'],
        'reviews.manage' => ['Moderate reviews', 'Customers'],
        'reports.view' => ['View reports', 'System'],
        'content.manage' => ['Manage content (banners, pages, FAQs)', 'System'],
        'users.manage' => ['Manage staff users & roles', 'System'],
        'notifications.manage' => ['Manage notifications', 'System'],
        'settings.manage' => ['Manage settings', 'System'],
    ];

    /** role slug => [name, description, permissions ('*' = all)] */
    public const ROLES = [
        'super_admin' => ['Super Admin', 'Full access to everything', '*'],
        'manager' => ['Manager', 'Runs the showroom day to day', ['*', '-users.manage', '-settings.manage']],
        'sales' => ['Sales Executive', 'Bikes, orders, customers and bookings', [
            'dashboard.view', 'bikes.manage', 'brands.manage', 'categories.manage', 'inventory.manage', 'orders.manage',
            'payments.manage', 'delivery.manage', 'coupons.manage', 'testrides.manage', 'customers.manage', 'reviews.manage', 'reports.view',
        ]],
        'workshop' => ['Workshop Manager', 'Service center operations', [
            'dashboard.view', 'services.manage', 'bookings.manage', 'mechanics.manage', 'garage.manage', 'parts.manage', 'inventory.manage', 'customers.manage',
        ]],
        'content' => ['Content Editor', 'Website content and reviews', [
            'dashboard.view', 'content.manage', 'reviews.manage', 'brands.manage', 'categories.manage', 'notifications.manage',
        ]],
        'customer' => ['Customer', 'Storefront customer (no admin access)', []],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $slug => [$name, $group]) {
            Permission::updateOrCreate(['slug' => $slug], ['name' => $name, 'group' => $group]);
        }
        $all = Permission::pluck('id', 'slug');

        foreach (self::ROLES as $slug => [$name, $desc, $perms]) {
            $role = Role::updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $desc]);
            if ($perms === '*') {
                $perms = ['*'];
            }
            $slugs = [];
            foreach ($perms as $p) {
                if ($p === '*') {
                    $slugs = array_keys(self::PERMISSIONS);
                } elseif (str_starts_with($p, '-')) {
                    $slugs = array_values(array_diff($slugs, [substr($p, 1)]));
                } else {
                    $slugs[] = $p;
                }
            }
            $role->permissions()->sync($all->only($slugs)->values()->all());
        }
    }
}
