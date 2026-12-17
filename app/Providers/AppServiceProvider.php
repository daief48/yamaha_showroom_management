<?php

namespace App\Providers;

use App\Models\Bike;
use App\Models\Product;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        // The site is served over HTTPS (via Cloudflare), but the origin receives plain
        // HTTP, so generated URLs would otherwise be http:// — forcing the scheme keeps
        // canonical tags, og:url and the sitemap on https in production.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Polymorphic aliases stored in *_type columns (existing FQCN values keep working).
        Relation::morphMap(['bike' => Bike::class, 'product' => Product::class]);

        // Super admin bypasses every gate/policy; permission slugs double as gate abilities (`can:orders.manage`).
        Gate::before(function (?User $user, string $ability) {
            if (! $user) {
                return null;
            }
            if ($user->isSuperAdmin()) {
                return true;
            }

            return preg_match('/^[a-z]+\.(manage|view)$/', $ability) ? $user->hasPermission($ability) : null;
        });
    }
}
