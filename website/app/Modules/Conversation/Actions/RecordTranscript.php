<?php

namespace App\Modules\Conversation\Actions;

use App\Modules\Conversation\Enums\EndReason;
use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Models\AiMessage;
use App\Modules\Conversation\Models\AiSession;
use App\Support\Api\ApiException;

/**
 * Menyimpan transcript dan tanda hidup dari klien. Transcript hanya memengaruhi evaluasi siswa itu sendiri;
 * kuota tidak pernah dihitung dari sini.
 *
 * @phpstan-type Message array{sequence: int, speaker: string, content: string, start_ms?: int, end_ms?: int}
 */
class RecordTranscript
{
    public function __construct(private readonly EndConversation $end) {}

    /** @param list<Message> $messages */
    public function handle(AiSession $session, array $messages): AiSession
    {
        if (! $this->isOpen($session)) {
            throw new ApiException('session_closed', 409, __('This conversation has ended.'));
        }

        $this->store($session, $messages);

        if ($session->status === SessionStatus::Active) {
            if ($session->isPastDeadline()) {
                return $this->end->handle($session, EndReason::TimeLimit);
            }

            $session->update(['last_seen_at' => now()]);
        }

        return $session;
    }

    /** @param list<Message> $messages */
    public function store(AiSession $session, array $messages): void
    {
        if ($messages === []) {
            return;
        }

        // Ucapan yang sama bisa dikirim lagi dengan isi yang lebih lengkap.
        AiMessage::upsert(
            array_map(fn (array $message) => [
                'ai_session_id' => $session->id,
                'sequence' => $message['sequence'],
                'speaker' => $message['speaker'],
                'content' => trim($message['content']),
                'start_ms' => $message['start_ms'] ?? 0,
                'end_ms' => $message['end_ms'] ?? 0,
            ], $messages),
            ['ai_session_id', 'sequence'],
            ['content', 'start_ms', 'end_ms'],
        );
    }

    /** Potongan terakhir masih diterima sesaat setelah server menutup percakapan, selama belum dievaluasi. */
    private function isOpen(AiSession $session): bool
    {
        return match ($session->status) {
            SessionStatus::Active, SessionStatus::Ending => true,
            SessionStatus::Completed => $session->ended_at?->isAfter(now()->subMinute())
                && $session->evaluation?->status === EvaluationStatus::Pending,
            default => false,
        };
    }
}
