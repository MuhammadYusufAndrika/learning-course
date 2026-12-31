<?php

namespace App\Modules\Conversation\Actions;

use App\Modules\Ai\Contracts\VoiceClosing;
use App\Modules\Ai\Contracts\VoiceGateway;
use App\Modules\Conversation\Enums\EndReason;
use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Enums\Speaker;
use App\Modules\Conversation\Jobs\EvaluateConversation;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Subscription\Contracts\AiQuota;
use Illuminate\Support\Facades\DB;

class EndConversation
{
    /** Batas minimal agar percakapan dihitung sebagai kegiatan belajar dan streak. */
    private const int ACTIVITY_SECONDS = 60;

    public function __construct(
        private readonly VoiceGateway $voice,
        private readonly AiQuota $quota,
        private readonly LearningGateway $learning,
    ) {}

    /** Aman dipanggil berkali-kali dan bersamaan: hanya pemanggil pertama yang menutup dan memotong kuota. */
    public function handle(AiSession $session, EndReason $reason): AiSession
    {
        $claimed = DB::transaction(function () use ($session, $reason): bool {
            $locked = AiSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === SessionStatus::Created) {
                $locked->update(['status' => SessionStatus::Canceled, 'ended_at' => now()]);
            }

            if ($locked->status !== SessionStatus::Active) {
                return false;
            }

            $locked->update([
                'status' => SessionStatus::Ending,
                'end_reason' => $reason,
                'ended_at' => $locked->isPastDeadline() ? $locked->deadline_at : now(),
            ]);

            return true;
        });

        $session->refresh();

        return $claimed ? $this->finish($session) : $session;
    }

    /** Menutup di penyedia dan memotong kuota. Juga dipakai untuk session yang macet di status `ending`. */
    public function finish(AiSession $session): AiSession
    {
        $closing = $this->voice->close($session->ai_provider_id, (string) $session->provider_session_id);
        $clock = $this->clock($session);
        $seconds = $this->billable($session, $closing, $clock);

        $finished = DB::transaction(function () use ($session, $closing, $clock, $seconds): bool {
            $locked = AiSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== SessionStatus::Ending) {
                return false;
            }

            $billed = $this->quota->settle($session->id, $seconds);
            $failed = $billed === 0 && $locked->end_reason === EndReason::ConnectionFailed;
            $locked->update([
                'status' => $failed ? SessionStatus::Failed : SessionStatus::Completed,
                'provider_seconds' => $closing->seconds,
                'billed_seconds' => $billed,
                // Mungkin masih berjalan di penyedia, jadi biayanya perlu dilihat admin.
                'needs_review' => ! $closing->confirmed,
            ]);
            $this->voice->recordUsage($session->ai_provider_id, $session->user_id, $session->id, $closing->seconds ?? $clock);

            if (! $failed) {
                $locked->evaluation()->create(['status' => EvaluationStatus::Pending]);
            }

            return ! $failed;
        });

        $session->refresh();

        if ($finished) {
            $this->afterwards($session);
        }

        return $session;
    }

    private function afterwards(AiSession $session): void
    {
        // Jika server yang menutup, klien mungkin masih mengirim ucapan terakhirnya.
        EvaluateConversation::dispatch($session->id)->delay($session->end_reason === EndReason::User ? 0 : 15);

        if ($session->user !== null && $session->billed_seconds >= self::ACTIVITY_SECONDS) {
            $this->learning->recordActivity($session->user, ActivityType::ConversationCompleted, 'ai_session', $session->id, $session->billed_seconds);
        }
    }

    /** Lama percakapan menurut jam server. */
    private function clock(AiSession $session): int
    {
        return $session->started_at === null || $session->ended_at === null
            ? 0 : max(0, (int) ceil($session->started_at->diffInSeconds($session->ended_at)));
    }

    /**
     * Durasi resmi penyedia diutamakan, dan tidak pernah lebih lama dari jam server. Keringanan untuk koneksi
     * yang gagal dibatasi per hari, karena laporannya datang dari klien dan bisa dipalsukan.
     */
    private function billable(AiSession $session, VoiceClosing $closing, int $clock): int
    {
        $lenient = in_array($session->end_reason, [EndReason::ConnectionFailed, EndReason::ConnectionLost], true)
            && $this->failuresToday($session) < config()->integer('ai.conversation.free_failures_per_day');

        if ($lenient && $session->end_reason === EndReason::ConnectionFailed
            && $clock <= config()->integer('ai.conversation.failure_window_seconds')
            && ! $session->messages()->where('speaker', Speaker::Tutor)->exists()) {
            return 0;
        }

        if ($closing->seconds !== null) {
            return min($closing->seconds, $clock);
        }

        // Tanpa durasi resmi, koneksi yang putus dihitung sampai tanda hidup terakhir.
        return $lenient && $session->end_reason === EndReason::ConnectionLost && $session->started_at !== null && $session->last_seen_at !== null
            ? min($clock, (int) ceil($session->started_at->diffInSeconds($session->last_seen_at))) : $clock;
    }

    private function failuresToday(AiSession $session): int
    {
        return AiSession::withTrashed()->where('user_id', $session->user_id)->whereKeyNot($session->id)
            ->whereIn('end_reason', [EndReason::ConnectionFailed, EndReason::ConnectionLost])
            ->where('created_at', '>', now()->subDay())->count();
    }
}
