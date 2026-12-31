<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Support\Api\ApiException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

/** Login 2FA untuk mobile, yang tidak punya session web. */
class TwoFactorChallenge
{
    public function __construct(private readonly TwoFactorAuthenticationProvider $provider) {}

    public function create(User $user): string
    {
        $token = Str::random(64);
        Cache::put($this->key($token), $user->id, $this->seconds());

        return $token;
    }

    public function verify(string $token, ?string $code, ?string $recoveryCode): User
    {
        $key = $this->key($token);
        $user = User::whereKey(Cache::get($key))->first();

        // Dihitung per akun agar tantangan baru tidak mengatur ulang batas.
        $limiter = 'two-factor-api:'.$user?->id;

        if ($user === null || ! $user->isActive() || ! $user->hasEnabledTwoFactorAuthentication()) {
            throw ApiException::unauthenticated('invalid_challenge');
        }

        if (RateLimiter::tooManyAttempts($limiter, config()->integer('identity.two_factor_max_attempts'))) {
            Cache::forget($key);

            throw new ApiException('rate_limited', 429, __('Too many attempts. Please try again later.'), [
                'retry_after' => RateLimiter::availableIn($limiter),
            ]);
        }

        if (! $this->codeIsValid($user, $code) && ! $this->recoveryCodeIsValid($user, $recoveryCode)) {
            RateLimiter::hit($limiter, $this->seconds());

            throw new ApiException('invalid_two_factor_code', 422, __('The provided two factor authentication code was invalid.'));
        }

        // pull() memastikan tantangan hanya bisa dipakai sekali.
        if (Cache::pull($key) === null) {
            throw ApiException::unauthenticated('invalid_challenge');
        }

        RateLimiter::clear($limiter);

        return $user;
    }

    private function codeIsValid(User $user, ?string $code): bool
    {
        return $code !== null
            && $this->provider->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $code);
    }

    private function recoveryCodeIsValid(User $user, ?string $recoveryCode): bool
    {
        if ($recoveryCode === null) {
            return false;
        }

        foreach ($user->recoveryCodes() as $stored) {
            if (hash_equals($stored, $recoveryCode)) {
                $user->replaceRecoveryCode($stored);

                return true;
            }
        }

        return false;
    }

    private function key(string $token): string
    {
        return 'two-factor-challenge:'.hash('sha256', $token);
    }

    private function seconds(): int
    {
        return config()->integer('identity.two_factor_challenge_minutes') * 60;
    }
}
