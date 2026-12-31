<?php

namespace App\Modules\Payment\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Jobs\ProcessWebhook;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class MidtransWebhookController extends Controller
{
    private const array IDENTITY = ['transaction_id', 'order_id', 'status_code', 'transaction_status', 'fraud_status', 'refund_amount'];

    /** Dipanggil Midtrans. Isinya disimpan lalu diproses di queue, dan statusnya ditanyakan ulang ke Midtrans. */
    public function __invoke(Request $request, PaymentGateway $gateway): JsonResponse
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->json()->all();

        if (! $gateway->verifyWebhook($payload)) {
            Log::warning('A payment notification had a wrong signature.', ['ip' => $request->ip()]);

            return response()->json(['error' => ['code' => 'invalid_signature']], 403);
        }

        try {
            // Pengiriman ulang menemukan baris yang sama, jadi tidak diproses dua kali.
            $event = PaymentWebhookEvent::createOrFirst(
                ['provider' => $gateway->code(), 'event_key' => hash('sha256', json_encode(array_map(fn (string $name) => $payload[$name] ?? null, self::IDENTITY), JSON_THROW_ON_ERROR))],
                [
                    'order_id' => Str::limit((string) $payload['order_id'], 100, ''),
                    'event' => is_string($payload['transaction_status'] ?? null) ? Str::limit(Str::lower($payload['transaction_status']), 50, '') : 'unknown',
                    'payload' => $payload,
                    'received_at' => now(),
                ],
            );

            if ($event->refresh()->processed_at === null) {
                ProcessWebhook::dispatch($event->id);
            }
        } catch (Throwable $e) {
            report($e);

            // Midtrans mengirim ulang sampai empat kali untuk 503.
            return response()->json(['error' => ['code' => 'service_unavailable']], 503);
        }

        return response()->json(['data' => ['received' => true]]);
    }
}
