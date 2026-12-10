<?php

namespace App\Http\Requests\Storefront;

use App\Services\EmiCalculator;
use Illuminate\Foundation\Http\FormRequest;

class EmiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'down_payment' => ['required', 'numeric', 'min:0'],
            'rate' => ['required', 'numeric', 'min:0', 'max:'.EmiCalculator::MAX_RATE],
            'tenure' => ['required', 'integer', 'min:'.EmiCalculator::MIN_TENURE, 'max:'.EmiCalculator::MAX_TENURE],
        ];
    }
}
