<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Ops\CustomerBikeRequest;
use App\Models\CustomerBike;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class CustomerBikeController extends Controller
{
    public function index(Request $request)
    {
        $bikes = CustomerBike::query()->with('user:id,name,phone')->withCount('serviceBookings')
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.trim($request->string('q')).'%';
                $q->where(fn ($w) => $w->where('brand', 'like', $t)->orWhere('model', 'like', $t)->orWhere('reg_no', 'like', $t)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $t)->orWhere('email', 'like', $t)));
            })
            ->latest()->paginate(15)->withQueryString();

        return view('admin.garage.index', compact('bikes'));
    }

    public function show(CustomerBike $bike)
    {
        $bike->load(['user', 'serviceBookings.service']);

        return view('admin.garage.show', compact('bike'));
    }

    public function edit(CustomerBike $bike)
    {
        return view('admin.garage.edit', compact('bike'));
    }

    public function update(CustomerBikeRequest $request, CustomerBike $bike)
    {
        $bike->update($request->validated());
        AuditLogger::log('customer_bike.updated', $bike);

        return redirect()->route('admin.garage.show', $bike)->with('success', 'Bike updated.');
    }

    public function destroy(CustomerBike $bike)
    {
        $bike->delete();
        AuditLogger::log('customer_bike.deleted', $bike);

        return redirect()->route('admin.garage.index')->with('success', 'Bike removed from garage.');
    }
}
