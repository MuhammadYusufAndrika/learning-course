<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Data\IssuedTokens;
use App\Modules\Identity\Models\UserSession;
use App\Support\Api\ApiException;
use Illuminate\Support\Facades\DB;

class RefreshSession
{
    public function __construct(
        private readonly IssueSession $issueSession,
        private readonly RevokeSessions $revokeSessions,
    ) {}

    public function handle(string $refreshToken): IssuedTokens
    {
        $hash = IssueSession::hash($refreshToken);

        // Pencabutan harus tersimpan, jadi penolakan dilempar setelah commit.
        $tokens = DB::transaction(function () use ($hash): ?IssuedTokens {
            $session = UserSession::query()
                ->active()
                ->where(fn ($query) => $query
                    ->where('refresh_token_hash', $hash)
                    ->orWhere('previous_token_hash', $hash))
                ->lockForUpdate()
                ->first();

            if ($session === null || ! $session->user?->isActive()) {
                return null;
            }

            if ($session->refresh_token_hash === $hash) {
                $session->previous_token_hash = $hash;
                $session->rotated_at = now();
            } elseif ($session->rotated_at?->lt(now()->subSeconds(config()->integer('identity.refresh_grace_seconds')))) {
                // Token lama muncul lagi: anggap dicuri dan putus perangkat ini.
                $this->revokeSessions->one($session, 'refresh_token_reused');

                return null;
            }

            return $this->issueSession->issueFor($session);
        });

        return $tokens ?? throw ApiException::unauthenticated('invalid_refresh_token');
    }
}
