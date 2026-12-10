<?php

namespace App\Http\Requests\Admin\Ops;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    /** Valid forward transitions. Refunds go through the refund form. */
    public static function allowedFrom(OrderStatus $from): array
    {
        return match ($from) {
            OrderStatus::Pending => [OrderStatus::Confirmed, OrderStatus::Cancelled],
            OrderStatus::Confirmed => [OrderStatus::Processing, OrderStatus::Cancelled],
            OrderStatus::Processing => [OrderStatus::Shipped, OrderStatus::Cancelled],
            OrderStatus::Shipped => [OrderStatus::Delivered],
            default => [],
        };
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('orders.manage') ?? false;
    }

    public function rules(): array
    {
        /** @var Order $order */
        $order = $this->route('order');
        $allowed = array_map(fn ($s) => $s->value, self::allowedFrom($order->status));

        return [
            'status' => ['required', Rule::in($allowed)],
            'note' => ['nullable', 'string', 'max:500'],
            'tracking_no' => [Rule::requiredIf($this->input('status') === OrderStatus::Shipped->value), 'nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return ['status.in' => 'That status change is not allowed from the current order status.'];
    }
}
