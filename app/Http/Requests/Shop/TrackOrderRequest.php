<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class TrackOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_no' => ['required', 'string', 'max:40'],
            'contact' => ['required', 'string', 'max:190'],
        ];
    }

    public function attributes(): array
    {
        return ['order_no' => 'order number', 'contact' => 'phone or email'];
    }
}
