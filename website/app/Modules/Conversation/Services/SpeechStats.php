<?php

namespace App\Modules\Conversation\Services;

use App\Modules\Conversation\Enums\Speaker;
use App\Modules\Conversation\Models\AiMessage;

/** Angka yang bisa dihitung dari transcript, tanpa menebak dari audio. */
final readonly class SpeechStats
{
    /** Dipakai jika klien tidak mengirim waktu ucapan. */
    private const int MS_PER_WORD = 400;

    private function __construct(public int $turns, public int $words, public int $seconds) {}

    /** @param iterable<AiMessage> $messages */
    public static function of(iterable $messages): self
    {
        $turns = $words = $ms = 0;

        foreach ($messages as $message) {
            if ($message->speaker !== Speaker::User) {
                continue;
            }

            $count = preg_match_all('/[\p{L}\p{N}]+/u', $message->content);
            $turns++;
            $words += $count;
            // Waktu dari klien dibatasi supaya jeda panjang tidak dihitung sebagai bicara.
            $spoken = $message->end_ms - $message->start_ms;
            $ms += $spoken > 0 ? min($spoken, $count * self::MS_PER_WORD * 3) : $count * self::MS_PER_WORD;
        }

        return new self($turns, (int) $words, intdiv($ms, 1000));
    }

    /** @return array{learner_turns: int, learner_words: int, learner_seconds: int, words_per_minute: int} */
    public function toArray(): array
    {
        return [
            'learner_turns' => $this->turns,
            'learner_words' => $this->words,
            'learner_seconds' => $this->seconds,
            'words_per_minute' => $this->seconds > 0 ? (int) round($this->words / $this->seconds * 60) : 0,
        ];
    }
}
