<?php

namespace App\Http\Requests\Admin\Catalog;

use App\Models\ProductCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('categories.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'sort' => $this->input('sort') === null || $this->input('sort') === '' ? 0 : $this->input('sort'),
            'parent_id' => $this->input('parent_id') ?: null,
        ]);
    }

    public function rules(): array
    {
        $current = $this->route('productCategory');

        return [
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'exists:product_categories,id', function ($attr, $value, $fail) use ($current) {
                if (! $current || ! $value) {
                    return;
                }
                if ((int) $value === $current->id) {
                    return $fail('A category cannot be its own parent.');
                }
                // prevent cycles: walk up from the chosen parent
                $p = ProductCategory::find($value);
                while ($p) {
                    if ($p->parent_id === $current->id) {
                        return $fail('A category cannot be moved under one of its own sub-categories.');
                    }
                    $p = $p->parent_id ? ProductCategory::find($p->parent_id) : null;
                }
            }],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort' => ['integer', 'min:0', 'max:65000'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ];
    }
}
