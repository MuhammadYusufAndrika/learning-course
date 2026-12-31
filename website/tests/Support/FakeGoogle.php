<?php

namespace Tests\Support;

use App\Modules\Payment\Models\StoreProduct;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Meniru Google Play Developer API, Pub/Sub, dan Firebase Cloud Messaging sesuai dokumentasinya. */
class FakeGoogle
{
    public const string AUDIENCE = 'https://example.test/api/v1/webhooks/google-play';

    public const string ACCOUNT = 'pubsub@example-project.iam.gserviceaccount.com';

    /** @var array<string, array<string, mixed>> pembelian menurut token */
    public array $purchases = [];

    /** @var list<string> */
    public array $acknowledged = [];

    /** @var list<array<string, mixed>> */
    public array $pushes = [];

    /** @var array<string, array{int, string}> jawaban gagal menurut token push */
    public array $pushErrors = [];

    public bool $isDown = false;

    /** @var array{pem: string, n: string, e: string}|null */
    private static ?array $key = null;

    private int $messages = 0;

    public function __construct()
    {
        // Kuncinya dibuat saat test berjalan, jadi tidak ada private key di repository.
        $file = sys_get_temp_dir().'/german-course-test-google-'.getmypid().'.json';
        file_put_contents($file, json_encode([
            'type' => 'service_account', 'project_id' => 'example-project', 'private_key_id' => 'k1', 'private_key' => self::key()['pem'],
            'client_email' => 'server@example-project.iam.gserviceaccount.com', 'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
        config([
            'payment.google.service_account' => $file,
            'payment.google.package' => 'com.example.app',
            'payment.google.pubsub_audience' => self::AUDIENCE,
            'payment.google.pubsub_account' => self::ACCOUNT,
            'services.firebase.service_account' => $file,
        ]);
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => $this->answer($request));
    }

    public function sell(string ...$plans): void
    {
        foreach ($plans as $plan) {
            StoreProduct::sell($plan, 'google', "plan_$plan", 'monthly');
        }
    }

    /** @param array<string, mixed> $extra */
    public function buy(string $token, string $accountId, string $plan, string $expiresAt, string $order, string $state = 'ACTIVE', array $extra = []): void
    {
        $this->purchases[$token] = [
            'kind' => 'androidpublisher#subscriptionPurchaseV2',
            'startTime' => now()->toIso8601ZuluString(),
            'subscriptionState' => "SUBSCRIPTION_STATE_$state",
            'acknowledgementState' => in_array($token, $this->acknowledged, true) ? 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED' : 'ACKNOWLEDGEMENT_STATE_PENDING',
            'externalAccountIdentifiers' => ['obfuscatedExternalAccountId' => $accountId],
            'lineItems' => [self::item($plan, $expiresAt, $order, in_array($state, ['ACTIVE', 'IN_GRACE_PERIOD', 'ON_HOLD'], true))],
            ...$extra,
        ];
    }

    /** @return array<string, mixed> */
    public static function item(string $plan, ?string $expiresAt, ?string $order, bool $renews = true): array
    {
        return array_filter([
            'productId' => "plan_$plan",
            'expiryTime' => $expiresAt,
            'latestSuccessfulOrderId' => $order,
            'autoRenewingPlan' => ['autoRenewEnabled' => $renews],
            'offerDetails' => ['basePlanId' => 'monthly'],
        ], fn (mixed $value) => $value !== null);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function message(array $data, ?string $id = null): array
    {
        return [
            'message' => [
                'messageId' => $id ?? 'm'.++$this->messages,
                'data' => base64_encode(json_encode(['version' => '1.0', 'packageName' => 'com.example.app', 'eventTimeMillis' => '1', ...$data], JSON_THROW_ON_ERROR)),
            ],
            'subscription' => 'projects/example-project/subscriptions/play',
        ];
    }

    /** @param array<string, mixed> $claims */
    public function token(array $claims = []): string
    {
        return JWT::encode([
            'iss' => 'https://accounts.google.com', 'aud' => self::AUDIENCE, 'email' => self::ACCOUNT, 'email_verified' => true,
            'iat' => time(), 'exp' => time() + 3600, ...$claims,
        ], self::key()['pem'], 'RS256', 'k1');
    }

    private function answer(Request $request): mixed
    {
        if ($this->isDown) {
            throw new ConnectionException('timeout');
        }

        $url = $request->url();

        if ($url === 'https://oauth2.googleapis.com/token') {
            return Http::response(['access_token' => 'access', 'expires_in' => 3599, 'token_type' => 'Bearer']);
        }

        if ($url === 'https://www.googleapis.com/oauth2/v3/certs') {
            return Http::response(['keys' => [['kid' => 'k1', 'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'n' => self::key()['n'], 'e' => self::key()['e']]]]);
        }

        if ($url === 'https://fcm.googleapis.com/v1/projects/example-project/messages:send') {
            [$status, $code] = $this->pushErrors[$request['message']['fid']] ?? [200, ''];

            if ($status !== 200) {
                return Http::response(['error' => ['code' => $status, 'message' => $code, 'details' => [['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => $code]]]], $status);
            }

            $this->pushes[] = $request['message'];

            return Http::response(['name' => 'projects/example-project/messages/1']);
        }

        $base = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/com.example.app/purchases/';

        if (preg_match('#^'.preg_quote($base, '#').'subscriptions/[^/]+/tokens/([^/:]+):acknowledge$#', $url, $match)) {
            $this->acknowledged[] = $match[1];

            return Http::response([]);
        }

        if (preg_match('#^'.preg_quote($base, '#').'subscriptionsv2/tokens/([^/]+)$#', $url, $match)) {
            return isset($this->purchases[$match[1]]) ? Http::response($this->purchases[$match[1]]) : Http::response(['error' => ['message' => 'not found']], 404);
        }

        return null;
    }

    /** @return array{pem: string, n: string, e: string} */
    private static function key(): array
    {
        if (self::$key === null) {
            $config = (string) tempnam(sys_get_temp_dir(), 'ssl');
            file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'config' => $config]);
            openssl_pkey_export($key, $pem, null, ['config' => $config]);
            unlink($config);
            $rsa = openssl_pkey_get_details($key)['rsa'];
            self::$key = ['pem' => $pem, 'n' => JWT::urlsafeB64Encode($rsa['n']), 'e' => JWT::urlsafeB64Encode($rsa['e'])];
        }

        return self::$key;
    }
}
