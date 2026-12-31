<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Models\DeviceToken;
use App\Modules\Identity\Models\UserSession;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class RevokeSessions
{
    public function one(UserSession $session, string $reason): void
    {
        DB::transaction(function () use ($session, $reason): void {
            $tokenId = $session->access_token_id;

            $session->update(['revoked_at' => now(), 'revoke_reason' => $reason, 'access_token_id' => null]);
            DeviceToken::where('user_session_id', $session->id)->delete();

            if ($tokenId !== null) {
                PersonalAccessToken::whereKey($tokenId)->delete();
            }
        });
    }

    public function all(User $user, string $reason): void
    {
        DB::transaction(function () use ($user, $reason): void {
            $user->mobileSessions()->whereNull('revoked_at')->update([
                'revoked_at' => now(),
                'revoke_reason' => $reason,
                'access_token_id' => null,
            ]);
            DeviceToken::where('user_id', $user->id)->delete();
            $user->tokens()->delete();
        });
    }
}
