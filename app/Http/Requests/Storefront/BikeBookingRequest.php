<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class BikeBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $colors = (array) ($this->route('bike')?->colors ?? []);

        return [
            'color' => $colors ? ['required', 'string', \Illuminate\Validation\Rule::in($colors)] : ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
