<?php

namespace App\Http\Requests\Admin\Ops;

use Illuminate\Foundation\Http\FormRequest;

class MechanicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('mechanics.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'specialty' => ['nullable', 'string', 'max:150'],
            'is_active' => ['boolean'],
        ];
    }
}
