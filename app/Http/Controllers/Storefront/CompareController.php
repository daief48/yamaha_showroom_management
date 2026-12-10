<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Bike;
use App\Services\CompareService;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    public function index(CompareService $compare)
    {
        $bikes = $compare->bikes();

        return view('storefront.compare.index', [
            'bikes' => $bikes,
            'rows' => $bikes->count() ? $compare->table($bikes) : [],
            'max' => CompareService::MAX,
        ]);
    }

    /** JSON for the floating tray. */
    public function state(CompareService $compare)
    {
        return response()->json(['items' => $compare->tray(), 'count' => $compare->count(), 'max' => CompareService::MAX]);
    }

    public function add(Request $request, Bike $bike, CompareService $compare)
    {
        abort_unless($bike->is_active, 404);
        $res = $compare->add($bike);
        if ($request->expectsJson()) {
            return response()->json(['ok' => $res['ok'], 'message' => $res['message'], 'items' => $compare->tray(), 'count' => $compare->count()], $res['ok'] ? 200 : 422);
        }

        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function remove(Request $request, Bike $bike, CompareService $compare)
    {
        $compare->remove($bike);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Removed from compare.', 'items' => $compare->tray(), 'count' => $compare->count()]);
        }

        return back()->with('success', 'Removed from compare.');
    }

    public function clear(Request $request, CompareService $compare)
    {
        $compare->clear();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Comparison cleared.', 'items' => [], 'count' => 0]);
        }

        return back()->with('success', 'Comparison cleared.');
    }
}
