<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission($this->routeIs('admin.test-rides.*') ? 'testrides.manage' : 'bookings.manage');
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(BookingStatus::class)],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
