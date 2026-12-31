<?php

namespace App\Modules\Payment\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Memastikan sebuah permintaan benar-benar dikirim Google Pub/Sub untuk langganan milik kita.
 *
 * @see https://docs.cloud.google.com/pubsub/docs/authenticate-push-subscriptions
 */
class PubSubToken
{
    private const string KEYS = 'https://www.googleapis.com/oauth2/v3/certs';

    public function isValid(?string $token): bool
    {
        $audience = (string) config('payment.google.pubsub_audience');
        $account = (string) config('payment.google.pubsub_account');

        if ($token === null || $audience === '' || $account === '') {
            return false;
        }

        try {
            $claims = JWT::decode($token, JWK::parseKeySet($this->keys($token), 'RS256'));
        } catch (Throwable) {
            return false;
        }

        return in_array($claims->iss ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            && ($claims->aud ?? '') === $audience
            && ($claims->email ?? '') === $account
            && ($claims->email_verified ?? false) === true;
    }

    /**
     * Google mengganti kuncinya secara berkala, jadi kunci yang belum dikenal diambil ulang.
     *
     * @return array<string, mixed>
     */
    private function keys(string $token): array
    {
        $header = json_decode(JWT::urlsafeB64Decode(explode('.', $token)[0]), true);
        $id = is_array($header) ? $header['kid'] ?? null : null;
        $keys = Cache::get('google-public-keys');

        // Token palsu dengan `kid` acak tidak boleh membuat server terus bertanya ke Google.
        if (! is_array($keys) || (! in_array($id, array_column($keys['keys'] ?? [], 'kid'), true) && Cache::add('google-public-keys:refresh', true, 60))) {
            $keys = Http::acceptJson()->connectTimeout(5)->timeout(10)->get(self::KEYS)->throw()->json();
            Cache::put('google-public-keys', $keys, now()->addHours(6));
        }

        return $keys;
    }
}
