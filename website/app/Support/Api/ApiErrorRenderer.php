<?php

namespace App\Support\Api;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Mengubah semua kegagalan API menjadi format error di docs/api-specification.md. */
class ApiErrorRenderer
{
    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        // Halaman web juga memanggil beberapa endpoint JSON.
        if (! $request->is('api/*') && ! ($e instanceof ApiException && $request->expectsJson())) {
            return null;
        }

        [$status, $code, $message, $details] = match (true) {
            $e instanceof ApiException => [$e->status, $e->errorCode, $e->getMessage(), $e->details],
            $e instanceof ValidationException => [422, 'validation_failed', __('The given data was invalid.'), $e->errors()],
            $e instanceof AuthenticationException => [401, $this->authCode($request), __('Please sign in again.'), []],
            $e instanceof HttpExceptionInterface => $this->http($e),
            default => [500, 'server_error', __('Something went wrong. Please try again.'), []],
        };

        return response()->json(['error' => [
            'code' => $code,
            'message' => $message,
            'details' => (object) $details,
            'request_id' => $request->attributes->get('request_id'),
        ]], $status, $e instanceof HttpExceptionInterface ? $e->getHeaders() : []);
    }

    /** @return array{int, string, string, array<string, mixed>} */
    private function http(HttpExceptionInterface $e): array
    {
        $status = $e->getStatusCode();

        return match ($status) {
            401 => [401, 'unauthenticated', __('Please sign in again.'), []],
            403 => [403, 'forbidden', __('You do not have access to this.'), []],
            404 => [404, 'not_found', __('Not found.'), []],
            405 => [405, 'method_not_allowed', __('This method is not allowed.'), []],
            429 => [429, 'rate_limited', __('Too many attempts. Please try again later.'), []],
            503 => [503, 'service_unavailable', __('The service is temporarily unavailable.'), []],
            default => [$status, $status >= 500 ? 'server_error' : 'request_failed', __('Something went wrong. Please try again.'), []],
        };
    }

    private function authCode(Request $request): string
    {
        $token = $request->bearerToken();
        $expired = $token !== null && PersonalAccessToken::findToken($token)?->expires_at?->isPast();

        return $expired ? 'token_expired' : 'unauthenticated';
    }
}
