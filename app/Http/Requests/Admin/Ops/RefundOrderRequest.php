<?php

namespace App\Http\Requests\Admin\Ops;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class RefundOrderRequest extends FormRequest
{
    /** Amount still refundable for an order (paid minus already refunded). */
    public static function refundable(Order $order): float
    {
        $paid = (float) $order->payments()->whereIn('status', ['paid', 'partially_refunded', 'refunded'])->sum('amount');
        $refunded = (float) $order->refunds()->where('status', '!=', 'failed')->sum('amount');

        return max(0, round($paid - $refunded, 2));
    }

    public function authorize(): bool
    {
        return ($this->user()?->hasPermission('orders.manage') || $this->user()?->hasPermission('payments.manage')) ?? false;
    }

    public function rules(): array
    {
        $max = self::refundable($this->route('order'));

        return [
            'amount' => ['required', 'numeric', 'gt:0', 'lte:'.$max],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['amount.lte' => 'Refund amount cannot exceed the refundable balance.'];
    }
}
