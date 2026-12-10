<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function isConfigured(): bool;

    /** Start a payment session and return the hosted payment page URL. Throws ShopException on failure. */
    public function initiate(Order $order, Payment $payment): string;

    /** Server-to-server verification of a callback/IPN payload. Never trusts the payload itself. */
    public function verify(Request|array $payload): VerificationResult;
}
