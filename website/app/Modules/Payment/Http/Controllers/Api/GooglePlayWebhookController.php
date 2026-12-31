<?php

namespace App\Modules\Payment\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Payment\Jobs\ProcessStoreWebhook;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Modules\Payment\Models\StoreTransaction;
use App\Modules\Payment\Services\PubSubToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Throwable;

/** @see https://developer.android.com/google/play/billing/rtdn-reference */
class GooglePlayWebhookController extends Controller
{
    private const int REVOKED = 12;

    private const int EXPIRED = 13;

    /** Dipanggil Google Pub/Sub. Isinya hanya pemicu; keadaan langganan ditanyakan ulang ke Google Play. */
    public function __invoke(Request $request, PubSubToken $token): JsonResponse
    {
        if (! $token->isValid($request->bearerToken())) {
            Log::warning('A Google Play notification had no valid token.', ['ip' => $request->ip()]);

            return response()->json(['error' => ['code' => 'invalid_signature']], 403);
        }

        $id = $request->input('message.messageId');
        $data = json_decode((string) base64_decode((string) $request->input('message.data'), true), true);

        // Pesan yang tidak bisa dipakai tetap dijawab 200, supaya Pub/Sub tidak mengirimnya terus.
        if (is_string($id) && is_array($data) && ($data['packageName'] ?? null) === config('payment.google.package')) {
            try {
                $this->receive($id, $data);
            } catch (Throwable $e) {
                report($e);

                return response()->json(['error' => ['code' => 'service_unavailable']], 503);
            }
        }

        return response()->json(['data' => ['received' => true]]);
    }

    /** @param array<string, mixed> $data */
    private function receive(string $id, array $data): void
    {
        $voided = $data['voidedPurchaseNotification'] ?? null;
        $notice = $data['subscriptionNotification'] ?? $voided;
        $purchaseToken = is_array($notice) ? $notice['purchaseToken'] ?? null : null;

        // Pesan uji dari Play Console, atau pembelian selain langganan.
        if (! is_string($purchaseToken) || ($voided !== null && ($voided['productType'] ?? null) !== 1)) {
            return;
        }

        $type = (int) ($notice['notificationType'] ?? 0);
        $event = PaymentWebhookEvent::createOrFirst(
            ['provider' => 'google', 'event_key' => hash('sha256', $id)],
            [
                'order_id' => StoreTransaction::hash($purchaseToken),
                'event' => $voided === null ? "subscription_$type" : 'voided',
                'payload' => ['token' => Crypt::encryptString($purchaseToken), 'is_voided' => $voided !== null || $type === self::REVOKED],
                'received_at' => now(),
            ],
        );

        if ($event->refresh()->processed_at === null) {
            // Saat paket diganti, pembelian lama berakhir bersamaan dengan datangnya yang baru. Yang baru didahulukan.
            ProcessStoreWebhook::dispatch($event->id)->delay($type === self::EXPIRED ? 60 : 0);
        }
    }
}
