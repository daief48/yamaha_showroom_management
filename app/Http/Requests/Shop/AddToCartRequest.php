<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:products,id'],
            'type' => ['nullable', 'in:product'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:99'],
        ];
    }
}
