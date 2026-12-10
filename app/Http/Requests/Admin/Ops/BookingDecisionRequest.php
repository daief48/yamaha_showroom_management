<?php

namespace App\Http\Requests\Admin\Ops;

use Illuminate\Foundation\Http\FormRequest;

/** Used for confirm / reject / cancel of a service booking (optional note). */
class BookingDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('bookings.manage') ?? false;
    }

    public function rules(): array
    {
        return ['note' => [$this->routeIs('admin.service-bookings.reject') ? 'required' : 'nullable', 'string', 'max:500']];
    }
}
