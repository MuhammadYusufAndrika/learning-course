<?php

namespace App\Support\Google;

use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use JsonException;
use Throwable;

/**
 * Akun layanan Google dari file JSON yang diunduh di Google Cloud.
 *
 * @see https://developers.google.com/identity/protocols/oauth2/service-account
 */
class ServiceAccount
{
    /** @var array<string, string>|null */
    private ?array $key = null;

    public function __construct(private readonly ?string $path) {}

    public function isConfigured(): bool
    {
        return isset($this->key()['client_email'], $this->key()['private_key'], $this->key()['project_id'], $this->key()['token_uri']);
    }

    public function projectId(): string
    {
        return $this->required('project_id');
    }

    /** Token akses untuk satu scope. Dipakai ulang sampai hampir kedaluwarsa. */
    public function token(string $scope): string
    {
        $cacheKey = 'google-token:'.hash('sha256', $this->required('client_email').'|'.$scope);
        $cached = Cache::get($cacheKey);

        if (is_string($cached)) {
            return $cached;
        }

        $now = now()->getTimestamp();

        try {
            $assertion = JWT::encode([
                'iss' => $this->required('client_email'),
                'scope' => $scope,
                'aud' => $this->required('token_uri'),
                'iat' => $now,
                'exp' => $now + 3600,
            ], $this->required('private_key'), 'RS256', $this->key()['private_key_id'] ?? null);
            $response = Http::asForm()->acceptJson()->connectTimeout(5)->timeout(15)->post($this->required('token_uri'), [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ]);
        } catch (GoogleFailure $e) {
            throw $e;
        } catch (ConnectionException $e) {
            throw new GoogleFailure('Google sign-in cannot be reached.', previous: $e);
        } catch (Throwable $e) {
            throw new GoogleFailure('The private key in the Google service account file is not valid.', previous: $e);
        }

        $token = $response->json('access_token');

        if (! $response->successful() || ! is_string($token)) {
            throw new GoogleFailure("Google refused the service account ({$response->status()}): ".mb_substr((string) $response->json('error_description', ''), 0, 200));
        }

        Cache::put($cacheKey, $token, max(60, (int) $response->json('expires_in', 3600) - 300));

        return $token;
    }

    private function required(string $name): string
    {
        return $this->key()[$name] ?? throw new GoogleFailure('The Google service account file is missing or incomplete.');
    }

    /** @return array<string, string> */
    private function key(): array
    {
        if ($this->key !== null) {
            return $this->key;
        }

        $path = (string) $this->path;
        // Jalur relatif dihitung dari folder aplikasi, bukan dari folder tempat proses dijalankan.
        $file = $path === '' || preg_match('#^([a-zA-Z]:)?[/\\\\]#', $path) ? $path : base_path($path);

        try {
            $data = $file !== '' && is_file($file) ? json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) : [];
        } catch (JsonException) {
            $data = [];
        }

        return $this->key = is_array($data) ? array_filter($data, is_string(...)) : [];
    }
}
