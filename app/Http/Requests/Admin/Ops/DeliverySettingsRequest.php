<?php

namespace App\Http\Requests\Admin\Ops;

use Illuminate\Foundation\Http\FormRequest;

class DeliverySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('delivery.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'delivery_charge_dhaka' => ['required', 'numeric', 'min:0', 'max:100000'],
            'delivery_charge_outside' => ['required', 'numeric', 'min:0', 'max:100000'],
            'free_delivery_threshold' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
        ];
    }
}
