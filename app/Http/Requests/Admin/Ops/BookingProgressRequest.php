<?php

namespace App\Http\Requests\Admin\Ops;

use App\Enums\ServiceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('bookings.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'service_status' => ['required', Rule::enum(ServiceStatus::class)],
            'progress_notes' => ['nullable', 'string', 'max:2000'],
            'final_cost' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ];
    }
}
