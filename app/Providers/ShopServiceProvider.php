<?php

namespace App\Providers;

use App\Listeners\MergeGuestCart;
use App\Services\Payment\SslCommerzGateway;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class ShopServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SslCommerzGateway::class);
    }

    public function boot(): void
    {
        Event::listen(Login::class, MergeGuestCart::class);
    }
}
