<?php

namespace App\Http\Requests\Admin\Ops;

use Illuminate\Foundation\Http\FormRequest;

class BulkDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('delivery.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:ship,deliver'],
            'orders' => ['required', 'array', 'min:1'],
            'orders.*' => ['integer', 'exists:orders,id'],
            'tracking' => ['nullable', 'array'],
            'tracking.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return ['orders.required' => 'Select at least one order.'];
    }
}
