<?php

namespace App\Http\Requests\Storefront;

use App\Http\Controllers\Storefront\TestRideController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TestRideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'bike_id' => ['required', Rule::exists('bikes', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'preferred_date' => ['required', 'date', 'after_or_equal:'.now()->addDay()->toDateString(), 'before_or_equal:'.now()->addDays(60)->toDateString()],
            'time_slot' => ['required', Rule::in(TestRideController::slots())],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'preferred_date.after_or_equal' => 'Please choose a date from tomorrow onwards.',
            'phone.regex' => 'Enter a valid phone number.',
        ];
    }
}
