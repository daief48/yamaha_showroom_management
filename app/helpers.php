<?php

use App\Services\SettingsService;
use Illuminate\Support\Facades\Storage;

if (! function_exists('setting')) {
    /** setting('site_name', 'Apex Motors') — reads from the settings table (cached). */
    function setting(?string $key = null, mixed $default = null): mixed
    {
        $svc = app(SettingsService::class);

        return $key === null ? $svc->all() : $svc->get($key, $default);
    }
}

if (! function_exists('asset_url')) {
    /**
     * Resolve an image path to a URL. Accepts absolute URLs, public/ files ("images/..."),
     * and storage/app/public uploads ("uploads/..."). Falls back to images/placeholder.svg.
     * $type is an optional hint (bike|product|brand|hero|avatar|service) for future per-type placeholders.
     */
    function asset_url(?string $path, ?string $type = null): string
    {
        if ($path) {
            if (preg_match('#^(https?:)?//#', $path)) {
                return $path;
            }
            $clean = ltrim($path, '/');
            if (is_file(public_path($clean))) {
                return asset($clean);
            }
            if (str_starts_with($clean, 'storage/') ? is_file(public_path($clean)) : Storage::disk('public')->exists($clean)) {
                return asset('storage/'.ltrim(preg_replace('#^storage/#', '', $clean), '/'));
            }
        }

        return asset('images/placeholder.svg');
    }
}

if (! function_exists('money')) {
    /** money(125000) => "৳1,25,000" (Bangladeshi digit grouping). */
    function money(float|int|string|null $amount, int $decimals = 0, string $symbol = '৳'): string
    {
        $amount = round((float) $amount, $decimals);
        $neg = $amount < 0;
        $parts = explode('.', number_format(abs($amount), $decimals, '.', ''));
        $int = $parts[0];
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $int = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3;
        }

        return ($neg ? '-' : '').$symbol.$int.($decimals ? '.'.$parts[1] : '');
    }
}

if (! function_exists('cart_count')) {
    /** Total item quantity in the current user's/session's cart (not memoised, so it is never stale). */
    function cart_count(): int
    {
        try {
            if (auth()->check()) {
                $cart = \App\Models\Cart::where('user_id', auth()->id())->first();
            } elseif (request()->hasSession() && request()->session()->getId()) {
                $cart = \App\Models\Cart::where('session_id', request()->session()->getId())->whereNull('user_id')->first();
            } else {
                return 0;
            }

            return $cart ? (int) $cart->items()->sum('quantity') : 0;
        } catch (\Throwable) {
            return 0;
        }
    }
}

if (! function_exists('wishlist_count')) {
    function wishlist_count(): int
    {
        try {
            return auth()->check() ? (int) \App\Models\Wishlist::where('user_id', auth()->id())->count() : 0;
        } catch (\Throwable) {
            return 0;
        }
    }
}
