<?php

namespace App\Modules\Conversation\Http\Resources;

use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Models\AiEvaluation;
use App\Modules\Conversation\Services\ConversationAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AiEvaluation */
class EvaluationResource extends JsonResource
{
    /** Jumlah koreksi pada evaluasi dasar (D-08). */
    private const int BASIC_MISTAKES = 3;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $isDone = $this->status === EvaluationStatus::Completed;
        $details = $this->details ?? [];
        /** @var list<array{quote: string, correction: string, explanation: string}> $mistakes */
        $mistakes = $details['mistakes'] ?? [];
        $isDetailed = $this->session === null || app(ConversationAccess::class)->showsDetails($this->session);

        return [
            'status' => $this->status->value,
            /** False untuk evaluasi dasar: skor, ringkasan, dan tiga koreksi utama. Bagian lainnya kosong. */
            'is_detailed' => $isDetailed,
            /** Skor 0-100 menurut kemampuan, hanya jika statusnya `completed`. */
            'scores' => array_map(fn (string $skill) => [
                'skill' => $skill,
                /** @var int|null */
                'score' => $isDone ? $this->resource->getAttribute($skill) : null,
                'note' => $isDetailed ? $details['notes'][$skill] ?? '' : '',
            ], AiEvaluation::SKILLS),
            /** Selalu false sampai ada analisis audio. Tampilkan sebagai "belum tersedia". */
            'pronunciation_available' => $this->pronunciation_available,
            'pronunciation' => $this->pronunciation,
            /** @var string */
            'summary' => $details['summary'] ?? '',
            'mistakes' => $isDetailed ? $mistakes : array_slice($mistakes, 0, self::BASIC_MISTAKES),
            /** Koreksi yang hanya ada di evaluasi lengkap. */
            'hidden_mistakes' => $isDetailed ? 0 : max(0, count($mistakes) - self::BASIC_MISTAKES),
            /** @var list<array{german: string, meaning: string}> */
            'vocabulary_items' => $isDetailed ? $details['vocabulary_items'] ?? [] : [],
            /** @var list<array{title: string, reason: string}> */
            'grammar_topics' => $isDetailed ? $details['grammar_topics'] ?? [] : [],
            /** @var list<string> */
            'suggestions' => $isDetailed ? $details['suggestions'] ?? [] : [],
            /** @var array{learner_turns: int, learner_words: int, learner_seconds: int, words_per_minute: int}|null */
            'stats' => $details['stats'] ?? null,
        ];
    }
}
