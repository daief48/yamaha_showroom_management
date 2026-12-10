<?php

namespace App\Http\Requests\Service;

use App\Services\SlotService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $slots = app(SlotService::class);

        return [
            'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)],
            'bike_mode' => ['nullable', 'in:garage,new'],
            'customer_bike_id' => ['nullable', 'required_if:bike_mode,garage', Rule::exists('customer_bikes', 'id')->where('user_id', $this->user()?->id)],
            'new_bike' => ['nullable', 'array'],
            'new_bike.brand' => ['nullable', 'required_if:bike_mode,new', 'string', 'max:60'],
            'new_bike.model' => ['nullable', 'required_if:bike_mode,new', 'string', 'max:80'],
            'new_bike.year' => ['nullable', 'integer', 'min:1980', 'max:'.(date('Y') + 1)],
            'new_bike.reg_no' => ['nullable', 'string', 'max:40'],
            'new_bike.color' => ['nullable', 'string', 'max:40'],
            'new_bike.engine_cc' => ['nullable', 'integer', 'min:50', 'max:3000'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:'.$slots->minDate()->toDateString(), 'before_or_equal:'.$slots->maxDate()->toDateString()],
            'time_slot' => ['required', 'string', Rule::in($slots->slots())],
            'include_parts' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** Normalised payload for ServiceBookingService::create(). */
    public function payload(): array
    {
        $d = $this->validated();
        if (($d['bike_mode'] ?? 'garage') === 'new') {
            $d['customer_bike_id'] = null;
        } else {
            unset($d['new_bike']);
        }

        return $d;
    }

    public function messages(): array
    {
        return [
            'customer_bike_id.required_if' => 'Please choose a bike from your garage or add a new one.',
            'customer_bike_id.exists' => 'Please choose one of your own bikes.',
            'new_bike.brand.required_if' => 'Enter your bike brand.',
            'new_bike.model.required_if' => 'Enter your bike model.',
        ];
    }
}
