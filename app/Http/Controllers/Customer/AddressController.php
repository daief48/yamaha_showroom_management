<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\AddressRequest;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    public function index(Request $request)
    {
        return view('customer.addresses.index', ['addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest()->get()]);
    }

    public function create()
    {
        return view('customer.addresses.form', ['address' => new Address(['is_default' => false])]);
    }

    public function store(AddressRequest $request)
    {
        $user = $request->user();
        DB::transaction(function () use ($request, $user) {
            $data = $request->validated();
            $data['is_default'] = $request->boolean('is_default') || ! $user->addresses()->exists();
            if ($data['is_default']) {
                $user->addresses()->update(['is_default' => false]);
            }
            $user->addresses()->create($data);
        });

        return redirect()->route('addresses.index')->with('success', 'Address saved.');
    }

    public function edit(Address $address)
    {
        $this->authorize('update', $address);

        return view('customer.addresses.form', compact('address'));
    }

    public function update(AddressRequest $request, Address $address)
    {
        $this->authorize('update', $address);
        DB::transaction(function () use ($request, $address) {
            $data = $request->validated();
            $data['is_default'] = $request->boolean('is_default') || $address->is_default;
            if ($data['is_default']) {
                Address::where('user_id', $address->user_id)->where('id', '!=', $address->id)->update(['is_default' => false]);
            }
            $address->update($data);
        });

        return redirect()->route('addresses.index')->with('success', 'Address updated.');
    }

    public function makeDefault(Address $address)
    {
        $this->authorize('update', $address);
        DB::transaction(function () use ($address) {
            Address::where('user_id', $address->user_id)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back()->with('success', 'Default address updated.');
    }

    public function destroy(Address $address)
    {
        $this->authorize('delete', $address);
        $wasDefault = $address->is_default;
        $userId = $address->user_id;
        $address->delete();
        if ($wasDefault) {
            Address::where('user_id', $userId)->latest()->first()?->update(['is_default' => true]);
        }

        return back()->with('success', 'Address removed.');
    }
}
