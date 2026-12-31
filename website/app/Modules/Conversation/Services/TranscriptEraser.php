<?php

namespace App\Modules\Conversation\Services;

use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Models\AiSession;
use Illuminate\Support\Facades\DB;

class TranscriptEraser
{
    /** Durasi, kuota, dan biaya tetap ada; isi percakapannya hilang untuk selamanya. */
    public function erase(AiSession $session, bool $withEvaluation = true): void
    {
        DB::transaction(function () use ($session, $withEvaluation): void {
            $session->messages()->delete();

            if ($withEvaluation) {
                $session->evaluation()->delete();
            }

            $session->update(['transcript_deleted_at' => $session->transcript_deleted_at ?? now()]);
        });

        $session->unsetRelations();
    }

    /** Dijalankan tiap hari. */
    public function eraseExpired(): void
    {
        $months = config()->integer('ai.conversation.transcript_months');

        AiSession::whereNull('transcript_deleted_at')->where('ended_at', '<', now()->subMonths($months))
            ->eachById(fn (AiSession $session) => $this->erase($session));

        // Tanpa izin menyimpan, transcript hanya ditahan sehari jika evaluasinya gagal dan masih bisa diulang.
        AiSession::whereNull('transcript_deleted_at')->where('keep_transcript', false)->where('ended_at', '<', now()->subDay())
            ->eachById(function (AiSession $session): void {
                $this->erase($session, withEvaluation: false);
                $session->evaluation()->where('status', EvaluationStatus::Pending)->update(['status' => EvaluationStatus::Failed]);
            });
    }

    public function eraseUser(int $userId): void
    {
        AiSession::withTrashed()->where('user_id', $userId)->eachById(fn (AiSession $session) => $this->erase($session));
    }
}
