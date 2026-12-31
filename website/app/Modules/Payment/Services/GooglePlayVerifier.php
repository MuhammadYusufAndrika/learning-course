<?php

namespace App\Modules\Payment\Services;

use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Contracts\StorePurchase;
use App\Modules\Payment\Contracts\StoreVerifier;
use App\Modules\Payment\Enums\StoreState;
use App\Support\Google\GoogleFailure;
use App\Support\Google\ServiceAccount;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/** @see https://developers.google.com/android-publisher/api-ref/rest/v3/purchases.subscriptionsv2 */
class GooglePlayVerifier implements StoreVerifier
{
    private const string SCOPE = 'https://www.googleapis.com/auth/androidpublisher';

    private readonly ServiceAccount $account;

    public function __construct()
    {
        $path = config('payment.google.service_account');
        $this->account = new ServiceAccount(is_string($path) ? $path : null);
    }

    public function store(): string
    {
        return 'google';
    }

    public function isConfigured(): bool
    {
        return $this->account->isConfigured() && $this->package() !== '';
    }

    public function find(string $token): ?StorePurchase
    {
        $response = $this->send(fn (PendingRequest $http) => $http->get($this->url('subscriptionsv2/tokens/'.rawurlencode($token))));

        // 410 untuk pembelian yang sudah lama berakhir, 400 untuk token yang bentuknya salah.
        if (in_array($response->status(), [400, 404, 410], true)) {
            return null;
        }

        $body = $response->json();
        $items = is_array($body) ? $body['lineItems'] ?? null : null;

        if (! $response->successful() || ! is_array($items) || $items === []) {
            throw $this->failure($response);
        }

        return $this->purchase($body, array_values($items));
    }

    public function acknowledge(string $token, string $productId): void
    {
        $response = $this->send(fn (PendingRequest $http) => $http->withBody('{}')
            ->post($this->url('subscriptions/'.rawurlencode($productId).'/tokens/'.rawurlencode($token).':acknowledge')));

        if (! $response->successful()) {
            throw $this->failure($response);
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  non-empty-list<array<string, mixed>>  $items
     */
    private function purchase(array $body, array $items): StorePurchase
    {
        // Saat pergantian paket dijadwalkan ada dua produk. Yang baru belum punya tanggal akhir.
        $current = collect($items)->sortByDesc(fn (array $item) => self::time($item['expiryTime'] ?? null)?->getTimestampMs() ?? 0)->first();
        $next = collect($items)->first(fn (array $item) => ! isset($item['expiryTime']) && $item !== $current);
        $name = (string) ($body['subscriptionState'] ?? '');
        $state = match ($name) {
            'SUBSCRIPTION_STATE_PENDING', 'SUBSCRIPTION_STATE_PENDING_PURCHASE_CANCELED' => StoreState::Pending,
            'SUBSCRIPTION_STATE_ACTIVE' => StoreState::Active,
            'SUBSCRIPTION_STATE_IN_GRACE_PERIOD' => StoreState::Grace,
            'SUBSCRIPTION_STATE_CANCELED' => StoreState::Canceled,
            'SUBSCRIPTION_STATE_ON_HOLD' => StoreState::OnHold,
            'SUBSCRIPTION_STATE_PAUSED' => StoreState::Paused,
            'SUBSCRIPTION_STATE_EXPIRED' => StoreState::Expired,
            default => throw new GatewayFailure("Google Play sent an unknown state: $name"),
        };
        $account = Arr::get($body, 'externalAccountIdentifiers.obfuscatedExternalAccountId')
            ?? Arr::get($body, 'outOfAppPurchaseContext.expiredExternalAccountIdentifiers.obfuscatedExternalAccountId');

        return new StorePurchase(
            $state,
            (string) ($current['productId'] ?? ''),
            (string) Arr::get($current, 'offerDetails.basePlanId', ''),
            self::time($current['expiryTime'] ?? null),
            in_array($state, [StoreState::Active, StoreState::Grace], true)
                && (Arr::get($current, 'autoRenewingPlan.autoRenewEnabled') === true || $next !== null),
            self::text($current['latestSuccessfulOrderId'] ?? $body['latestOrderId'] ?? null),
            self::text($account),
            self::text($body['linkedPurchaseToken'] ?? Arr::get($body, 'outOfAppPurchaseContext.expiredPurchaseToken')),
            ($body['acknowledgementState'] ?? '') === 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED',
            isset($body['testPurchase']),
            $next === null ? null : ['product_id' => (string) $next['productId'], 'base_plan_id' => (string) Arr::get($next, 'offerDetails.basePlanId', '')],
            // Nama dan email akun Google tidak dibutuhkan, dan tokennya disimpan terenkripsi di kolom sendiri.
            Arr::except($body, ['subscribeWithGoogleInfo', 'linkedPurchaseToken', 'outOfAppPurchaseContext']),
        );
    }

    /** @param callable(PendingRequest): Response $call */
    private function send(callable $call): Response
    {
        if (! $this->isConfigured()) {
            throw new GatewayFailure('Google Play is not configured.');
        }

        try {
            return $call(Http::withToken($this->account->token(self::SCOPE))->acceptJson()->asJson()->connectTimeout(5)->timeout(15));
        } catch (GoogleFailure $e) {
            throw new GatewayFailure($e->getMessage(), previous: $e);
        } catch (ConnectionException $e) {
            throw new GatewayFailure('Google Play cannot be reached.', previous: $e);
        }
    }

    private function failure(Response $response): GatewayFailure
    {
        return new GatewayFailure(mb_substr("Google Play {$response->status()}: ".((string) $response->json('error.message') ?: 'unexpected answer'), 0, 480));
    }

    private function url(string $path): string
    {
        $custom = config('payment.google.api_url');
        $base = is_string($custom) && $custom !== '' ? rtrim($custom, '/') : 'https://androidpublisher.googleapis.com';

        return $base.'/androidpublisher/v3/applications/'.rawurlencode($this->package()).'/purchases/'.$path;
    }

    private function package(): string
    {
        return (string) config('payment.google.package');
    }

    private static function time(mixed $value): ?CarbonImmutable
    {
        // Presisi database sampai detik.
        return is_string($value) ? CarbonImmutable::parse($value)->utc()->startOfSecond() : null;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
