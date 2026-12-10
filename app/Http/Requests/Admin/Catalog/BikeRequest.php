<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Enums\BikeCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BikeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('bikes.manage');
    }

    protected function prepareForValidation(): void
    {
        $colors = $this->input('colors');
        if (is_string($colors)) {
            $colors = array_filter(array_map('trim', explode(',', $colors)));
        }
        $this->merge([
            'colors' => array_values(array_unique(array_filter((array) $colors, fn ($c) => is_string($c) && trim($c) !== ''))),
            'is_featured' => $this->boolean('is_featured'),
            'is_active' => $this->boolean('is_active'),
            'specs' => array_values(array_filter((array) $this->input('specs', []), fn ($r) => is_array($r) && (trim((string) ($r['key'] ?? '')) !== '' || trim((string) ($r['value'] ?? '')) !== ''))),
        ]);
    }

    public function rules(): array
    {
        $bike = $this->route('bike');
        $img = ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'];

        return [
            'brand_id' => ['required', 'exists:brands,id'],
            'bike_category_id' => ['nullable', 'exists:bike_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'model_year' => ['nullable', 'integer', 'between:1950,'.(date('Y') + 2)],
            'condition' => ['required', Rule::enum(BikeCondition::class)],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('bikes', 'sku')->ignore($bike?->id)],
            'engine_cc' => ['nullable', 'integer', 'min:0', 'max:65000'],
            'mileage' => ['nullable', 'string', 'max:60'],
            'transmission' => ['nullable', 'string', 'max:60'],
            'fuel_type' => ['nullable', 'string', 'max:60'],
            'power' => ['nullable', 'string', 'max:60'],
            'torque' => ['nullable', 'string', 'max:60'],
            'top_speed' => ['nullable', 'string', 'max:60'],
            'weight' => ['nullable', 'string', 'max:60'],
            'colors' => ['array', 'max:20'],
            'colors.*' => ['string', 'max:40'],
            'description' => ['nullable', 'string', 'max:20000'],
            'used_km' => ['nullable', 'integer', 'min:0'],
            'owner_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'reg_year' => ['nullable', 'integer', 'between:1950,'.(date('Y') + 1)],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'thumbnail' => ['nullable', 'file', ...$img],
            'images' => ['nullable', 'array', 'max:20'],
            'images.*' => ['file', ...$img],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'image_order' => ['nullable', 'array'],
            'image_order.*' => ['integer'],
            'cover_image_id' => ['nullable', 'integer'],
            'specs' => ['array', 'max:60'],
            'specs.*.group' => ['nullable', 'string', 'max:60'],
            'specs.*.key' => ['required', 'string', 'max:100'],
            'specs.*.value' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['discount_price.lt' => 'The discount price must be lower than the regular price.', 'specs.*.key.required' => 'Each specification needs a name.', 'specs.*.value.required' => 'Each specification needs a value.'];
    }
}
