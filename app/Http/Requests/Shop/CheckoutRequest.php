<?php

namespace App\Http\Requests\Shop;

use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Services\DeliveryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $new = ! $this->filled('address_id');

        return [
            'address_id' => ['nullable', 'integer', Rule::exists('addresses', 'id')->where('user_id', $this->user()?->id)],
            'name' => [Rule::requiredIf($new), 'nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => [Rule::requiredIf($new), 'nullable', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
            'address_line' => [Rule::requiredIf($new), 'nullable', 'string', 'max:255'],
            'city' => [Rule::requiredIf($new), 'nullable', 'string', 'max:100'],
            'district' => [Rule::requiredIf($new), 'nullable', 'string', Rule::in(DeliveryService::DISTRICTS)],
            'postcode' => ['nullable', 'string', 'max:20'],
            'save_address' => ['nullable', 'boolean'],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number (e.g. 01712345678).',
            'address_line.required' => 'Please enter your delivery address or choose a saved one.',
        ];
    }

    /** Delivery details resolved from the saved address (verified as owned by the user) or the submitted fields. */
    public function addressData(): array
    {
        if ($this->filled('address_id')) {
            $a = Address::query()->where('user_id', $this->user()->id)->findOrFail($this->integer('address_id'));

            return [
                'name' => $a->name, 'phone' => $a->phone, 'address_line' => $a->address_line, 'city' => $a->city,
                'district' => $a->district, 'postcode' => $a->postcode, 'email' => $this->input('email') ?: $this->user()->email,
            ];
        }

        return [
            'name' => $this->input('name'), 'phone' => $this->input('phone'), 'address_line' => $this->input('address_line'),
            'city' => $this->input('city'), 'district' => $this->input('district'), 'postcode' => $this->input('postcode'),
            'email' => $this->input('email') ?: $this->user()->email,
        ];
    }
}
