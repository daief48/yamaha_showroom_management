<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\WishlistToggleRequest;
use App\Models\Bike;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $items = Wishlist::where('user_id', $request->user()->id)->with('wishable')->latest()->get()
            ->filter(fn ($w) => $w->wishable && $w->wishable->is_active);
        $bikes = $items->where('wishable_type', 'bike')->pluck('wishable')->each->load('brand');
        $products = $items->where('wishable_type', 'product')->pluck('wishable');

        return view('storefront.wishlist.index', compact('bikes', 'products'));
    }

    public function toggle(WishlistToggleRequest $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Please log in to use your wishlist.', 'login' => route('login')], 401);
        }
        $d = $request->validated();
        $model = $d['type'] === 'bike' ? Bike::active()->find($d['id']) : Product::active()->find($d['id']);
        if (! $model) {
            return response()->json(['message' => 'Item not found.'], 404);
        }

        $existing = Wishlist::where(['user_id' => $user->id, 'wishable_type' => $d['type'], 'wishable_id' => $model->id]);
        if ($existing->exists()) {
            $existing->delete();
            $on = false;
        } else {
            Wishlist::firstOrCreate(['user_id' => $user->id, 'wishable_type' => $d['type'], 'wishable_id' => $model->id]);
            $on = true;
        }

        return response()->json([
            'wishlisted' => $on,
            'count' => Wishlist::where('user_id', $user->id)->count(),
            'message' => $on ? "{$model->name} added to wishlist" : "{$model->name} removed from wishlist",
        ]);
    }
}
