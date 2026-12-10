<?php

namespace App\Http\Requests\Shop;

use App\Services\DeliveryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliveryEstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['district' => ['required', 'string', Rule::in(DeliveryService::DISTRICTS)]];
    }
}
