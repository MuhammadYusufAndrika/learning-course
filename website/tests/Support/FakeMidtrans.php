<?php

namespace Tests\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** Meniru jawaban Midtrans Snap dan Core API sesuai dokumentasinya. */
class FakeMidtrans
{
    public const string KEY = 'SB-Mid-server-test';

    /** @var array<string, array<string, mixed>> status menurut order ID */
    public array $orders = [];

    public bool $isDown = false;

    /** @var array<string, mixed>|null jawaban untuk permintaan refund berikutnya */
    public ?array $refundAnswer = null;

    public function __construct()
    {
        config(['payment.midtrans.server_key' => self::KEY]);
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => $this->answer($request));
    }

    /** @param array<string, mixed> $extra */
    public function set(string $orderId, string $status, int $amount, array $extra = []): void
    {
        $this->orders[$orderId] = [
            'status_code' => in_array($status, ['pending', 'authorize'], true) ? '201' : (in_array($status, ['deny', 'expire'], true) ? '202' : '200'),
            'transaction_id' => 'tx-'.$orderId,
            'order_id' => $orderId,
            'payment_type' => 'qris',
            'transaction_status' => $status,
            'fraud_status' => 'accept',
            'gross_amount' => $amount.'.00',
            'currency' => 'IDR',
            'transaction_time' => '2026-03-10 15:01:00',
            'settlement_time' => '2026-03-10 15:02:00',
            ...$extra,
        ];
    }

    /** @return array<string, mixed> isi webhook untuk status yang sedang berlaku */
    public function notification(string $orderId): array
    {
        $order = $this->orders[$orderId];

        return [...$order, 'signature_key' => hash('sha512', $order['order_id'].$order['status_code'].$order['gross_amount'].self::KEY)];
    }

    private function answer(Request $request): mixed
    {
        if ($this->isDown) {
            throw new ConnectionException('timeout');
        }

        if ($request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions') {
            return Http::response(['token' => 't', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/'.$request['transaction_details']['order_id']], 201);
        }

        preg_match('#^https://api\.sandbox\.midtrans\.com/v2/([^/]+)/(status|refund)$#', $request->url(), $match);

        if (($match[2] ?? '') === 'refund') {
            return Http::response($this->refundAnswer ?? ['status_code' => '200', 'transaction_status' => 'refund']);
        }

        return Http::response($this->orders[$match[1] ?? ''] ?? ['status_code' => '404', 'status_message' => "Transaction doesn't exist."]);
    }
}
