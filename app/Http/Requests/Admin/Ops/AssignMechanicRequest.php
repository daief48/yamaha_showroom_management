<?php

namespace App\Http\Requests\Admin\Ops;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignMechanicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('bookings.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'mechanic_id' => ['required', Rule::exists('mechanics', 'id')->where('is_active', true)],
        ];
    }
}
