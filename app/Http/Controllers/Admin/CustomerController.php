<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Ops\CustomerRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    private function customers(): Builder
    {
        return User::query()->where(fn ($q) => $q->whereNull('role_id')->orWhereHas('role', fn ($r) => $r->where('slug', 'customer')));
    }

    private function resolve(User $customer): User
    {
        abort_unless($this->customers()->whereKey($customer->id)->exists(), 404);

        return $customer;
    }

    public function index(Request $request)
    {
        $customers = $this->customers()->withCount(['orders', 'serviceBookings', 'customerBikes'])
            ->withSum(['orders as spend' => fn ($q) => $q->whereIn('status', ['confirmed', 'processing', 'shipped', 'delivered'])], 'total')
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.trim($request->string('q')).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('email', 'like', $t)->orWhere('phone', 'like', $t));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->string('status') === 'active'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(User $customer)
    {
        $this->resolve($customer);
        $customer->load(['addresses']);

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->latest('placed_at')->limit(10)->get(),
            'bookings' => $customer->serviceBookings()->with('service:id,name')->latest('scheduled_date')->limit(10)->get(),
            'bikes' => $customer->customerBikes()->get(),
            'totalSpend' => (float) $customer->orders()->whereIn('status', ['confirmed', 'processing', 'shipped', 'delivered'])->sum('total'),
            'orderCount' => $customer->orders()->count(),
        ]);
    }

    public function edit(User $customer)
    {
        return view('admin.customers.edit', ['customer' => $this->resolve($customer)]);
    }

    public function update(CustomerRequest $request, User $customer)
    {
        $this->resolve($customer)->update($request->validated());
        AuditLogger::log('customer.updated', $customer);

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer updated.');
    }

    public function toggle(Request $request, User $customer)
    {
        if ($customer->id === $request->user()->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        if ($customer->isSuperAdmin() || ! $customer->isCustomer()) {
            return back()->with('error', 'Staff and super admin accounts cannot be changed from here.');
        }

        $customer->update(['is_active' => ! $customer->is_active]);
        AuditLogger::log($customer->is_active ? 'customer.activated' : 'customer.deactivated', $customer);

        return back()->with('success', $customer->is_active ? 'Customer activated.' : 'Customer deactivated.');
    }
}
