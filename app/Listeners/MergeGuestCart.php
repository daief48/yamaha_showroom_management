<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;

class MergeGuestCart
{
    public function __construct(private CartService $carts)
    {
    }

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User || ! app()->bound('request') || ! request()->hasSession()) {
            return;
        }
        // Login fires before the controller regenerates the session id, so this is still the guest cart's id.
        $this->carts->mergeGuestCart(request()->session()->getId(), $event->user);
    }
}
