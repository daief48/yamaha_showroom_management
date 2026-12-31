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
 *   &ver=<sha> stamp public/version.txt after a clean run — the deploy pipeline
 *             uses it to mark the release fully live (set automatically).
 */

// ---------------------------------------------------------------------------
// Phase 0 — extract a full-deploy bundle, if one was just uploaded.
//
// This runs in plain PHP, BEFORE requiring vendor/autoload.php, because on a
// fresh (or freshly cleaned) server vendor/ does not exist yet — it lives
// inside release.zip. Uploading one zip and extracting it here is far faster
// than mirroring vendor's ~10k files over FTPS one TLS handshake at a time.
// An incremental deploy uploads no zip, so this block is simply skipped.
// ---------------------------------------------------------------------------
$root = dirname(__DIR__);               // docroot == Laravel base path
$bundle = $root . '/release.zip';

if (is_file($bundle)) {
    setup_verify_key($root);            // guard the extractor (vendor not loaded yet)

    if (! class_exists('ZipArchive')) {
        http_response_code(500);
        exit("ERROR: PHP 'zip' extension is not enabled — cannot extract release.zip\n");
    }

    @set_time_limit(0);
    @ignore_user_abort(true);

    $za = new ZipArchive();
    if ($za->open($bundle) !== true) {
        http_response_code(500);
        exit("ERROR: could not open release.zip\n");
    }
    if (! $za->extractTo($root)) {
        $za->close();
        http_response_code(500);
        exit("ERROR: extracting release.zip failed\n");
    }
    $za->close();
    @unlink($bundle);                   // so a retried call does not extract twice
}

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

// Make sure the uploads tree exists and is writable. On shared cPanel hosting a
// missing or non-writable storage/app/public/uploads is what makes an image upload
// (logo, banners, bikes, products…) return a 500 — PHP warns on the failed mkdir and
// Laravel promotes that warning to an ErrorException.
echo "\n== UPLOAD DIRS ==\n";
$publicStorage = $root . '/storage/app/public';
@chmod($publicStorage, 0775);
foreach (['uploads', 'uploads/site', 'uploads/banners', 'uploads/bikes', 'uploads/products',
    'uploads/brands', 'uploads/categories', 'uploads/videos', 'uploads/services',
    'uploads/avatars', 'uploads/garage'] as $d) {
    $full = $publicStorage . '/' . $d;
    if (! is_dir($full)) {
        @mkdir($full, 0775, true);
    }
    @chmod($full, 0775);
    echo (is_dir($full) && is_writable($full) ? 'ok    ' : 'FAIL  ') . $d . "\n";
}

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

// Finalize the deploy state only after a clean run: the pipeline left
// public/version.txt on a "deploying full <sha>" marker, so if anything above
// had failed the next deploy would re-send the whole release instead of
// treating a half-finished upload as live.
$ver = preg_replace('/[^0-9a-fA-F]/', '', (string) ($_GET['ver'] ?? ''));
if ($ver !== '') {
    @file_put_contents(__DIR__ . '/version.txt', $ver);
    echo "\n== STAMPED version.txt = {$ver} ==\n";
}

// Diagnostics: &diag=1 simulates the settings page load to surface any error.
if (($_GET['diag'] ?? '') === '1') {
    echo "\n== DIAGNOSTICS ==\n";
    // 1. Check storage writable
    $ps = $root . '/storage/app/public';
    echo 'storage/app/public writable: ' . (is_writable($ps) ? 'YES' : 'NO') . "\n";
    echo 'uploads/site exists: ' . (is_dir($ps . '/uploads/site') ? 'YES' : 'NO') . "\n";
    echo 'uploads/site writable: ' . (is_writable($ps . '/uploads/site') ? 'YES' : 'NO') . "\n";

    // 2. Try rendering the settings page (the same code SettingController::index() runs)
    try {
        $groups = config('settings_defaults');
        $svc = app(\App\Services\SettingsService::class);
        $values = [];
        $hasSecret = [];
        foreach ($groups as $g) {
            foreach ($g['fields'] as $key => $f) {
                $raw = $svc->get($key);
                if ($f['type'] === 'secret') {
                    $hasSecret[$key] = filled($raw);
                    $values[$key] = '';
                } else {
                    $values[$key] = $raw;
                }
            }
        }
        echo "settings data OK — " . count($values) . " keys\n";
        // Try rendering the view
        $html = view('admin.settings.index', compact('groups', 'values', 'hasSecret'))->render();
        echo "view render OK — " . strlen($html) . " bytes\n";
    } catch (\Throwable $e) {
        echo "SETTINGS ERROR: " . get_class($e) . "\n";
        echo $e->getMessage() . "\n";
        echo $e->getFile() . ':' . $e->getLine() . "\n";
        // Show first 5 stack frames
        foreach (array_slice($e->getTrace(), 0, 5) as $i => $f) {
            echo "  #$i " . ($f['file'] ?? '?') . ':' . ($f['line'] ?? '?') . ' ' . ($f['class'] ?? '') . ($f['type'] ?? '') . ($f['function'] ?? '') . "\n";
        }
    }

    // 3. Check the most recent log entry
    $logFile = $root . '/storage/logs/laravel.log';
    if (is_file($logFile)) {
        $tail = '';
        $fh = fopen($logFile, 'r');
        if ($fh) {
            fseek($fh, max(0, filesize($logFile) - 4000));
            $tail = fread($fh, 4000);
            fclose($fh);
        }
        echo "\n== LAST LOG (tail 4 KB) ==\n" . $tail . "\n";
    } else {
        echo "no laravel.log found\n";
    }
}

// Quick error log dump: &errors=1 writes the last 8 KB of laravel.log to a temporary
// public file and shows its URL. Auto-deletes on the next deploy (setup.php clear caches).
if (($_GET['errors'] ?? '') === '1') {
    $logFile = $root . '/storage/logs/laravel.log';
    $dump = "No log file found.\n";
    if (is_file($logFile)) {
        $fh = fopen($logFile, 'r');
        if ($fh) {
            fseek($fh, max(0, filesize($logFile) - 8192));
            $dump = fread($fh, 8192);
            fclose($fh);
        }
    }
    $token = bin2hex(random_bytes(8));
    $dumpPath = __DIR__ . "/error-dump-{$token}.txt";
    file_put_contents($dumpPath, $dump);
    $url = rtrim(config('app.url'), '/') . "/error-dump-{$token}.txt";
    echo "\n== ERROR DUMP written ==\n{$url}\n";
    echo "(Delete after reading — contains server details.)\n";
}

echo "\n== DONE ==\n";

/**
 * Verify ?key= against APP_KEY read straight from the .env file.
 *
 * Phase 0 needs this before Laravel (and config()) is available, so it cannot
 * use config('app.key'). The value matches: config('app.key') returns the raw
 * APP_KEY string, and ?key= is its last 16 characters.
 */
function setup_verify_key(string $root): void
{
    $key = '';
    $env = @file_get_contents($root . '/.env');
    if ($env !== false && preg_match('/^APP_KEY=(.*)$/m', $env, $m)) {
        $key = trim(trim($m[1]), "\"'");
    }
    $given = (string) ($_GET['key'] ?? '');
    if ($key === '' || $given === '' || ! hash_equals(substr($key, -16), $given)) {
        http_response_code(403);
        exit("Forbidden — pass the last 16 characters of APP_KEY as ?key=\n");
    }
}
