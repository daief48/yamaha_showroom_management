<?php

/**
 * Deployment helper for cPanel hosting without SSH.
 *
 * Clears the caches left by the previous release, then runs
 * `php artisan migrate --force` and `php artisan storage:link`.
 *
 * The deploy workflow calls this over HTTPS after every upload. You can also
 * open it in a browser:
 *
 *   https://neonauto.com.bd/public/setup.php?key=<last 16 chars of APP_KEY>
 *
 * APP_KEY lives in the server's .env (the string after "base64:"). The root
 * .htaccess blocks root-level *.php, which is why the /public/ path is used.
 *
 * One-time extras (append to the URL):
 *   &seed=1   run the production seeders (roles, settings, catalogue) — ONLY on a
 *             fresh install; refuses once the database already has accounts.
 *   &admin=1  create/refresh the admin login (admin@gmail.com) — idempotent, safe
 *             to run on a live site. CHANGE THE PASSWORD after first sign-in.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';

$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();

// config(), not env(): once `config:cache` has run Laravel no longer loads .env,
// so env('APP_KEY') is empty and every call would be refused.
$appKey = (string) config('app.key');
$given = (string) ($_GET['key'] ?? '');

if ($appKey === '' || $given === '' || ! hash_equals(substr($appKey, -16), $given)) {
    http_response_code(403);
    exit('Forbidden — pass the last 16 characters of APP_KEY as ?key=');
}

header('Content-Type: text/plain; charset=utf-8');

// Stale config/route/view caches from the previous release must not outlive a
// deploy, or the new code runs against the old compiled files.
echo "== CLEAR CACHES ==\n";
foreach (['config:clear', 'route:clear', 'view:clear', 'event:clear'] as $command) {
    Illuminate\Support\Facades\Artisan::call($command);
    echo Illuminate\Support\Facades\Artisan::output();
}

echo "\n== MIGRATE ==\n";
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
echo Illuminate\Support\Facades\Artisan::output();

echo "\n== STORAGE LINK ==\n";
Illuminate\Support\Facades\Artisan::call('storage:link');
echo Illuminate\Support\Facades\Artisan::output();

// Production seeders (roles, settings, catalogue). Fresh install only — never
// re-seeds a site that already has user accounts.
if (($_GET['seed'] ?? '') === '1') {
    echo "\n== SEED (production data) ==\n";
    if (Illuminate\Support\Facades\DB::table('users')->exists()) {
        echo "skipped — the database already has accounts (seed only runs on a fresh install)\n";
    } else {
        Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
        echo Illuminate\Support\Facades\Artisan::output();
    }
}

// Create/refresh the admin login. DatabaseSeeder deliberately skips admin accounts in
// production, so this provides a way in. Roles are seeded first (AdminUserSeeder needs
// them); both seeders are idempotent (updateOrCreate).
if (($_GET['admin'] ?? '') === '1') {
    echo "\n== ADMIN ACCOUNT ==\n";
    foreach (['RolePermissionSeeder', 'AdminUserSeeder'] as $seeder) {
        Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
        echo Illuminate\Support\Facades\Artisan::output();
    }
    echo "admin@gmail.com is ready — CHANGE THIS PASSWORD after signing in.\n";
}

echo "\n== DONE ==\n";
