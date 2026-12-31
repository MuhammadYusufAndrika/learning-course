<?php

namespace App\Modules\Conversation\Actions;

use App\Models\User;
use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Contracts\VoiceGateway;
use App\Modules\Ai\Contracts\VoiceRequest;
use App\Modules\Conversation\Enums\EndReason;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Jobs\EndConversationAtDeadline;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Services\ConversationAvailability;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Support\Api\ApiException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ConnectConversation
{
    public function __construct(
        private readonly ConversationAvailability $availability,
        private readonly AiQuota $quota,
        private readonly VoiceGateway $voice,
    ) {}

    /**
     * Menahan kuota, lalu menukar SDP dengan penyedia. Penyedia dipanggil di luar transaksi
     * supaya baris kuota tidak terkunci selama menunggu jaringan.
     *
     * @return string jawaban SDP
     */
    public function handle(User $user, AiSession $session, string $offer): string
    {
        $this->availability->ensureOpen();
        $this->hold($user, $session);

        try {
            $connection = $this->voice->connect($session->ai_provider_id, new VoiceRequest(
                $offer,
                $session->prompt_snapshot['instructions'] ?? '',
                $session->prompt_snapshot['opening'] ?? '',
                $session->tutor->voices ?? [],
                // Penyedia memakai tanda ini untuk membatasi penyalahgunaan. Bukan nama atau email.
                hash_hmac('sha256', "ai-user:{$user->id}", config()->string('app.key')),
            ));
        } catch (AiFailure $e) {
            $this->fail($session, $e->getMessage());

            throw new ApiException('provider_unavailable', 503, __('The AI tutor cannot be reached right now. Your AI minutes were not used.'));
        }

        $session->update([
            'status' => SessionStatus::Active,
            'provider_session_id' => $connection->sessionId,
            'started_at' => now(),
            'last_seen_at' => now(),
            'deadline_at' => now()->addSeconds($session->reserved_seconds),
        ]);

        EndConversationAtDeadline::dispatch($session->id)->delay($session->deadline_at);

        return $connection->answer;
    }

    /** Kuota dikembalikan utuh karena percakapannya tidak pernah terjadi. */
    public function fail(AiSession $session, string $error): void
    {
        Log::warning('AI conversation failed to start.', ['session' => $session->id, 'error' => $error]);

        DB::transaction(function () use ($session, $error): void {
            $this->quota->settle($session->id, 0);
            $session->update([
                'status' => SessionStatus::Failed,
                'end_reason' => EndReason::ProviderFailed,
                'ended_at' => now(),
                'billed_seconds' => 0,
                'error' => mb_substr($error, 0, 500),
            ]);
        });
    }

    private function hold(User $user, AiSession $session): void
    {
        try {
            DB::transaction(function () use ($user, $session): void {
                $locked = AiSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== SessionStatus::Created) {
                    throw new ApiException('session_not_startable', 409, __('This conversation has already been started. Start a new one.'));
                }

                if (AiSession::where('running_user_id', $user->id)->exists()) {
                    throw CreateConversation::alreadyRunning();
                }

                $locked->update([
                    'status' => SessionStatus::Initializing,
                    'reserved_seconds' => $this->quota->reserve(
                        $user, $session->id,
                        config()->integer('ai.conversation.min_seconds'),
                        config()->integer('ai.conversation.max_seconds'),
                    ),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Dua permintaan bersamaan sama-sama lolos pemeriksaan di atas; indeks unik menahan yang kedua.
            throw CreateConversation::alreadyRunning();
        }

        $session->refresh();
    }
}
