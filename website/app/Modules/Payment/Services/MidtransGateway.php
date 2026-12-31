<?php

namespace App\Modules\Payment\Services;

use App\Modules\Payment\Contracts\CheckoutRequest;
use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Contracts\GatewayStatus;
use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Enums\PaymentProblem;
use App\Modules\Payment\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Midtrans Snap dan Core API. Sumber aturannya ada di docs/payment-integration.md. */
class MidtransGateway implements PaymentGateway
{
    /** Cara bayar yang bisa dikembalikan lewat API. Virtual Account dan gerai tidak termasuk. */
    private const array REFUNDABLE = ['credit_card', 'gopay', 'shopeepay', 'dana', 'ovo', 'qris', 'kredivo', 'akulaku'];

    public function code(): string
    {
        return 'midtrans';
    }

    public function isConfigured(): bool
    {
        return filled(config('payment.midtrans.server_key'));
    }

    public function createCheckout(CheckoutRequest $request): string
    {
        $response = $this->send(fn (PendingRequest $http) => $http->post($this->url('snap').'/snap/v1/transactions', [
            'transaction_details' => ['order_id' => $request->orderId, 'gross_amount' => $request->amount],
            'item_details' => [[
                'id' => Str::limit($request->itemCode, 50, ''),
                'price' => $request->amount,
                'quantity' => 1,
                'name' => Str::limit($request->itemName, 50, ''),
            ]],
            'customer_details' => ['first_name' => Str::limit($request->customerName, 255, ''), 'email' => $request->customerEmail],
            'expiry' => [
                'start_time' => $request->createdAt->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'duration' => $request->hours,
                'unit' => 'hour',
            ],
            'page_expiry' => ['duration' => $request->hours, 'unit' => 'hour'],
            'callbacks' => ['finish' => $request->returnUrl],
        ]));
        $url = $response->json('redirect_url');

        if ($response->status() !== 201 || ! is_string($url) || ! Str::startsWith($url, ['https://', 'http://'])) {
            throw $this->failure($response);
        }

        return $url;
    }

    public function verifyWebhook(array $payload): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $name) {
            if (! is_string($payload[$name] ?? null)) {
                return false;
            }
        }

        $key = (string) config('payment.midtrans.server_key');

        return $key !== ''
            && hash_equals(hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$key), Str::lower($payload['signature_key']));
    }

    public function fetchStatus(string $orderId): ?GatewayStatus
    {
        $response = $this->send(fn (PendingRequest $http) => $http->get($this->url('api').'/v2/'.rawurlencode($orderId).'/status'));

        // Midtrans menulis hasilnya di isi jawaban, sehingga status HTTP saja tidak cukup.
        if ($response->status() === 404 || (string) $response->json('status_code') === '404') {
            return null;
        }

        if (! $response->successful() || ! is_string($response->json('transaction_status')) || $response->json('order_id') !== $orderId) {
            throw $this->failure($response);
        }

        return $this->status($response);
    }

    public function canRefund(?string $method): bool
    {
        return in_array($method, self::REFUNDABLE, true);
    }

    public function refund(string $orderId, string $refundKey, int $amount, string $reason): void
    {
        $response = $this->send(fn (PendingRequest $http) => $http->post($this->url('api').'/v2/'.rawurlencode($orderId).'/refund', [
            'refund_key' => $refundKey, 'amount' => $amount, 'reason' => Str::limit($reason, 255, ''),
        ]));

        if (! $response->successful() || (string) $response->json('status_code') !== '200') {
            throw $this->failure($response);
        }
    }

    private function status(Response $response): GatewayStatus
    {
        $body = $response->fluent();
        $name = $body->string('transaction_status')->lower()->toString();
        $fraud = $body->string('fraud_status')->lower()->toString();
        $isHeld = $name === 'capture' && $fraud === 'challenge';
        $paidAt = $body->get('settlement_time') ?? $body->get('transaction_time');

        return new GatewayStatus(
            match (true) {
                $isHeld, in_array($name, ['pending', 'authorize'], true) => PaymentStatus::Pending,
                $fraud === 'deny', in_array($name, ['deny', 'failure'], true) => PaymentStatus::Failed,
                $name === 'cancel' => PaymentStatus::Canceled,
                $name === 'expire' => PaymentStatus::Expired,
                // Jumlah yang dikembalikan dibaca dari `refunds`; status akhirnya dihitung dari sana.
                in_array($name, ['capture', 'settlement', 'refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true) => PaymentStatus::Paid,
                default => throw new GatewayFailure("Midtrans sent an unknown status: $name"),
            },
            $body->string('transaction_id')->toString(),
            $body->string('payment_type')->toString() ?: null,
            (int) round((float) $body->string('gross_amount')->toString()),
            $body->string('currency')->toString() ?: 'IDR',
            // Waktu Midtrans selalu WIB dan ditulis tanpa zona.
            is_string($paidAt) ? CarbonImmutable::parse($paidAt, 'Asia/Jakarta')->utc() : null,
            match (true) {
                $isHeld => PaymentProblem::Challenge,
                Str::contains($name, 'chargeback') => PaymentProblem::Chargeback,
                default => null,
            },
            $this->refunds($response, $name),
        );
    }

    /** @return list<array{key: string, amount: int}> */
    private function refunds(Response $response, string $name): array
    {
        $refunds = [];
        $rows = $response->json('refunds');

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (isset($row['refund_amount'])) {
                $id = $row['refund_key'] ?? $row['refund_chargeback_id'] ?? count($refunds);
                $refunds[] = ['key' => (string) $id, 'amount' => (int) round((float) $row['refund_amount'])];
            }
        }

        if ($refunds === [] && in_array($name, ['refund', 'partial_refund'], true)) {
            $amount = $response->json('refund_amount') ?? $response->json('gross_amount');
            $refunds[] = ['key' => (string) $response->json('transaction_id'), 'amount' => (int) round((float) $amount)];
        }

        return $refunds;
    }

    /** @param callable(PendingRequest): Response $call */
    private function send(callable $call): Response
    {
        if (! $this->isConfigured()) {
            throw new GatewayFailure('MIDTRANS_SERVER_KEY is empty.');
        }

        try {
            return $call(Http::withBasicAuth((string) config('payment.midtrans.server_key'), '')
                ->acceptJson()->asJson()->connectTimeout(5)->timeout(15));
        } catch (ConnectionException $e) {
            throw new GatewayFailure('Midtrans cannot be reached.', previous: $e);
        }
    }

    private function failure(Response $response): GatewayFailure
    {
        $messages = $response->json('error_messages');
        $message = is_array($messages) ? implode('; ', array_map(strval(...), $messages)) : (string) ($response->json('status_message') ?? '');

        return new GatewayFailure(Str::limit("Midtrans {$response->status()}: ".($message ?: 'unexpected answer'), 480));
    }

    private function url(string $kind): string
    {
        $custom = config("payment.midtrans.{$kind}_url");

        if (is_string($custom) && $custom !== '') {
            return rtrim($custom, '/');
        }

        $isProduction = config()->boolean('payment.midtrans.is_production');

        return match ($kind) {
            'snap' => $isProduction ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com',
            default => $isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com',
        };
    }
}
