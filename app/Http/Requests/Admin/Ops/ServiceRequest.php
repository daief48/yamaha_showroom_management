<?php

namespace App\Http\Requests\Admin\Ops;

use Illuminate\Foundation\Http\FormRequest;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('services.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $includes = collect((array) $this->input('includes', []))->map(fn ($v) => trim((string) $v))->filter()->values()->all();
        $this->merge([
            'includes' => $includes,
            'is_package' => $this->boolean('is_package'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'service_category_id' => ['nullable', 'exists:service_categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
            'is_package' => ['boolean'],
            'includes' => ['array', 'max:30'],
            'includes.*' => ['string', 'max:150'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif', 'max:2048'],
        ];
    }
}
