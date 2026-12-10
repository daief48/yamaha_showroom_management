<?php

foreach (['auth', 'storefront', 'shop', 'service', 'customer', 'admin_catalog', 'admin_ops', 'admin_system'] as $module) {
    require __DIR__ . "/modules/{$module}.php";
}
