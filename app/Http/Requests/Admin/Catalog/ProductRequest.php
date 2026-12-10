<?php

namespace App\Http\Requests\Admin\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('parts.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_featured' => $this->boolean('is_featured'), 'is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $img = ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'];

        return [
            'name' => ['required', 'string', 'max:180'],
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product?->id)],
            'product_category_id' => ['nullable', 'exists:product_categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'weight' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:20000'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'compatible_bikes' => ['nullable', 'array'],
            'compatible_bikes.*' => ['integer', 'exists:bikes,id'],
            'thumbnail' => ['nullable', 'file', ...$img],
            'images' => ['nullable', 'array', 'max:20'],
            'images.*' => ['file', ...$img],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'image_order' => ['nullable', 'array'],
            'image_order.*' => ['integer'],
            'cover_image_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return ['discount_price.lt' => 'The discount price must be lower than the regular price.'];
    }
}
