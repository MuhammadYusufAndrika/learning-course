<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Data\IssuedTokens;
use App\Modules\Identity\Models\UserSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IssueSession
{
    public function handle(User $user, string $deviceName, string $platform): IssuedTokens
    {
        return DB::transaction(function () use ($user, $deviceName, $platform): IssuedTokens {
            $session = new UserSession(['device_name' => $deviceName, 'platform' => $platform]);
            $session->user()->associate($user);

            return $this->issueFor($session);
        });
    }

    /** Memberi token baru pada session. Harus dipanggil di dalam transaksi. */
    public function issueFor(UserSession $session): IssuedTokens
    {
        /** @var User $user */
        $user = $session->user;
        $refreshToken = Str::random(64);
        $accessExpiresAt = now()->addMinutes(config()->integer('identity.access_token_minutes'));

        if ($session->access_token_id !== null) {
            $user->tokens()->whereKey($session->access_token_id)->delete();
        }

        $access = $user->createToken($session->device_name, ['mobile'], $accessExpiresAt);

        $session->fill([
            'refresh_token_hash' => self::hash($refreshToken),
            'access_token_id' => $access->accessToken->getKey(),
            'expires_at' => now()->addDays(config()->integer('identity.refresh_token_days')),
            'last_used_at' => now(),
        ])->save();

        return new IssuedTokens($session, $access->plainTextToken, $accessExpiresAt, $refreshToken);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
