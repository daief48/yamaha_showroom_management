<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\GarageBikeRequest;
use App\Models\CustomerBike;
use App\Services\ImageUploader;
use Illuminate\Http\Request;

class GarageController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    public function index(Request $request)
    {
        return view('customer.garage.index', ['bikes' => $request->user()->customerBikes()->withCount('serviceBookings')->latest()->paginate(9)]);
    }

    public function create()
    {
        return view('customer.garage.form', ['bike' => new CustomerBike]);
    }

    public function store(GarageBikeRequest $request, ImageUploader $uploader)
    {
        $data = $request->safe()->except(['image', 'engine_cc']);
        if ($request->hasFile('image')) {
            $data['image'] = $uploader->store($request->file('image'), 'uploads/garage');
        }
        $bike = new CustomerBike($data);
        $bike->user_id = $request->user()->id;
        $bike->engine_cc = $request->input('engine_cc') ?: null;
        $bike->save();

        return redirect()->route('garage.show', $bike)->with('success', 'Bike added to your garage.');
    }

    public function show(CustomerBike $garage)
    {
        $this->authorize('view', $garage);
        $history = $garage->serviceBookings()->with('service')->latest('scheduled_date')->get();

        return view('customer.garage.show', ['bike' => $garage, 'history' => $history]);
    }

    public function edit(CustomerBike $garage)
    {
        $this->authorize('update', $garage);

        return view('customer.garage.form', ['bike' => $garage]);
    }

    public function update(GarageBikeRequest $request, CustomerBike $garage, ImageUploader $uploader)
    {
        $this->authorize('update', $garage);
        $data = $request->safe()->except(['image', 'engine_cc']);
        if ($request->hasFile('image')) {
            $data['image'] = $uploader->store($request->file('image'), 'uploads/garage', $garage->image);
        }
        $garage->fill($data);
        $garage->engine_cc = $request->input('engine_cc') ?: null;
        $garage->save();

        return redirect()->route('garage.show', $garage)->with('success', 'Bike updated.');
    }

    public function destroy(CustomerBike $garage, ImageUploader $uploader)
    {
        $this->authorize('delete', $garage);
        $uploader->delete($garage->image);
        $garage->delete();

        return redirect()->route('garage.index')->with('success', 'Bike removed from your garage.');
    }
}
