<?php

namespace App\Modules\Ai\Services;

use App\Modules\Ai\Contracts\AiFailure;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Permintaan HTTP ke OpenAI dan Gemini. Tidak diulang otomatis: membuat percakapan suara dua kali berarti ditagih dua kali.
 * Pesan error penyedia disimpan untuk admin, tanpa isi permintaan dan tanpa API key.
 */
class ProviderHttp
{
    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function openai(string $path, array $body, int $timeout = 15): array
    {
        return $this->post('OpenAI', Http::withToken(config()->string('ai.keys.openai')), config('ai.urls.openai')."/$path", $body, $timeout);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function gemini(string $path, array $body, int $timeout = 15, bool $withKey = true): array
    {
        $headers = ['Api-Revision' => '2026-05-20', ...($withKey ? ['x-goog-api-key' => config()->string('ai.keys.gemini')] : [])];

        return $this->post('Gemini', Http::withHeaders($headers), config('ai.urls.gemini')."/$path", $body, $timeout);
    }

    /** Memeriksa API key dan nama model tanpa biaya. */
    public function hasModel(string $driver, string $model): void
    {
        $http = $driver === 'openai'
            ? Http::withToken(config()->string('ai.keys.openai'))
            : Http::withHeaders(['x-goog-api-key' => config()->string('ai.keys.gemini')]);
        $url = config("ai.urls.$driver").'/models/'.rawurlencode($model);

        $this->send($driver === 'openai' ? 'OpenAI' : 'Gemini', fn () => $http->acceptJson()->connectTimeout(5)->timeout(15)->get($url));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function post(string $name, PendingRequest $http, string $url, array $body, int $timeout): array
    {
        return $this->send($name, fn () => $http->acceptJson()->connectTimeout(5)->timeout($timeout)->post($url, $body === [] ? (object) [] : $body));
    }

    /**
     * @param  Closure(): Response  $request
     * @return array<string, mixed>
     */
    private function send(string $name, Closure $request): array
    {
        try {
            $response = $request();
        } catch (ConnectionException $e) {
            throw new AiFailure("$name: no connection.", previous: $e);
        }

        if ($response->failed()) {
            throw new AiFailure("$name: HTTP {$response->status()} ".mb_substr((string) $response->json('error.message', ''), 0, 300));
        }

        /** @var array<string, mixed> */
        return (array) $response->json();
    }
}
