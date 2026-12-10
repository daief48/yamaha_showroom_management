<?php

namespace App\Services\Payment;

use App\Enums\PaymentMethod;
use App\Exceptions\ShopException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SslCommerzGateway implements PaymentGateway
{
    /**
     * Credentials: admin settings (encrypted password) take precedence, config/.env is the fallback.
     *
     * @return array{store_id:?string,store_password:?string,sandbox:bool}
     */
    private function credentials(): array
    {
        $id = setting('sslcommerz_store_id');
        $pass = app(SettingsService::class)->secret('sslcommerz_store_password');
        if (filled($id) && filled($pass)) {
            return ['store_id' => $id, 'store_password' => $pass, 'sandbox' => filter_var(setting('sslcommerz_sandbox', '1'), FILTER_VALIDATE_BOOLEAN)];
        }

        return ['store_id' => config('payment.sslcommerz.store_id'), 'store_password' => config('payment.sslcommerz.store_password'),
            'sandbox' => (bool) config('payment.sslcommerz.sandbox')];
    }

    public function isConfigured(): bool
    {
        $c = $this->credentials();

        return filled($c['store_id']) && filled($c['store_password']);
    }

    private function baseUrl(): string
    {
        return rtrim($this->credentials()['sandbox'] ? config('payment.sslcommerz.sandbox_url') : config('payment.sslcommerz.live_url'), '/');
    }

    public function initiate(Order $order, Payment $payment): string
    {
        if (! $this->isConfigured()) {
            throw new ShopException('Online payment is not configured yet. Please choose Cash on Delivery.');
        }
        $cfg = $this->credentials() + config('payment.sslcommerz');
        $body = [
            'store_id' => $cfg['store_id'],
            'store_passwd' => $cfg['store_password'],
            'total_amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => config('payment.currency', 'BDT'),
            'tran_id' => $payment->tran_id,
            'success_url' => route('payment.success'),
            'fail_url' => route('payment.fail'),
            'cancel_url' => route('payment.cancel'),
            'ipn_url' => route('payment.ipn'),
            'cus_name' => $order->name,
            'cus_email' => $order->email ?: 'noemail@example.com',
            'cus_add1' => $order->address_line,
            'cus_city' => $order->city,
            'cus_postcode' => $order->postcode ?: '1000',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $order->phone,
            'shipping_method' => 'NO',
            'product_name' => 'Order '.$order->order_no,
            'product_category' => 'Motorcycle parts',
            'product_profile' => 'general',
            'num_of_item' => (int) $order->items()->sum('qty') ?: 1,
            'value_a' => $order->order_no,
        ];
        $card = config('payment.methods.'.$payment->method->value.'.multi_card_name');
        if ($card) {
            $body['multi_card_name'] = $card;
        }

        try {
            $res = Http::asForm()->timeout($cfg['timeout'])->post($this->baseUrl().$cfg['init_path'], $body);
        } catch (\Throwable $e) {
            Log::warning('SSLCommerz init failed: '.$e->getMessage());
            throw new ShopException('Could not reach the payment gateway. Please try again.');
        }
        $json = $res->json() ?? [];
        if (($json['status'] ?? null) !== 'SUCCESS' || empty($json['GatewayPageURL'])) {
            Log::warning('SSLCommerz init rejected', ['response' => $json]);
            throw new ShopException('The payment gateway rejected the request. Please try again or use Cash on Delivery.');
        }

        return $json['GatewayPageURL'];
    }

    public function verify(Request|array $payload): VerificationResult
    {
        $data = $payload instanceof Request ? $payload->all() : $payload;
        $tranId = (string) ($data['tran_id'] ?? '');
        $valId = (string) ($data['val_id'] ?? '');
        $payment = $tranId !== '' ? Payment::query()->where('tran_id', $tranId)->first() : null;
        if (! $payment) {
            return VerificationResult::invalid('Unknown transaction.');
        }
        if ($valId === '' || ! $this->isConfigured()) {
            return VerificationResult::invalid('Missing validation id.', $payment);
        }
        $cfg = $this->credentials() + config('payment.sslcommerz');
        try {
            $res = Http::timeout($cfg['timeout'])->get($this->baseUrl().$cfg['validation_path'], [
                'val_id' => $valId, 'store_id' => $cfg['store_id'], 'store_passwd' => $cfg['store_password'], 'format' => 'json',
            ]);
        } catch (\Throwable $e) {
            Log::warning('SSLCommerz validation failed: '.$e->getMessage());

            return VerificationResult::invalid('Validation service unreachable.', $payment);
        }
        $r = $res->json() ?? [];
        if (! in_array($r['status'] ?? '', ['VALID', 'VALIDATED'], true)) {
            return VerificationResult::invalid('Gateway status: '.($r['status'] ?? 'unknown'), $payment, $r);
        }
        if (($r['tran_id'] ?? null) !== $payment->tran_id) {
            return VerificationResult::invalid('Transaction id mismatch.', $payment, $r);
        }
        $currency = strtoupper((string) ($r['currency_type'] ?? $r['currency'] ?? ''));
        $expectedCurrency = strtoupper(config('payment.currency', 'BDT'));
        // When the customer paid in another currency SSLCommerz reports the converted BDT figure in currency_amount.
        $paid = $currency === $expectedCurrency ? ($r['amount'] ?? null) : ($r['currency_amount'] ?? null);
        if ($currency !== $expectedCurrency && ! isset($r['currency_amount'])) {
            return VerificationResult::invalid('Currency mismatch.', $payment, $r);
        }
        if (! is_numeric($paid) || abs((float) $paid - (float) $payment->amount) > 0.01) {
            return VerificationResult::invalid('Amount mismatch.', $payment, $r);
        }
        if (! empty($r['store_id']) && $r['store_id'] !== $cfg['store_id']) {
            return VerificationResult::invalid('Store mismatch.', $payment, $r);
        }

        return new VerificationResult(true, $payment, $r, null, $valId);
    }

    public static function supports(PaymentMethod $m): bool
    {
        return $m !== PaymentMethod::Cod;
    }
}
