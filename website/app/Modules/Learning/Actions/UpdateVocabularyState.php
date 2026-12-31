<?php

namespace App\Modules\Learning\Actions;

use App\Models\User;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Models\UserVocabulary;
use App\Modules\Learning\Models\Vocabulary;

class UpdateVocabularyState
{
    public function __construct(private readonly RecordActivity $activity) {}

    public function save(User $user, Vocabulary $vocabulary, ?bool $saved, ?bool $favorite): UserVocabulary
    {
        $card = $this->card($user, $vocabulary);

        if ($saved !== null) {
            $card->saved_at = $saved ? ($card->saved_at ?? now()->toImmutable()) : null;
            // Kata yang baru disimpan langsung bisa di-review.
            $card->next_review_at = $saved ? ($card->next_review_at ?? now()->toImmutable()) : $card->next_review_at;
        }

        if ($favorite !== null) {
            $card->is_favorite = $favorite;
        }

        $card->save();

        return $card;
    }

    public function review(User $user, Vocabulary $vocabulary, bool $correct): UserVocabulary
    {
        $card = $this->card($user, $vocabulary);
        $isDue = $card->next_review_at === null || $card->next_review_at->lessThanOrEqualTo(now());

        if (! $correct) {
            $card->box = 1;
            $card->wrong_count = (int) $card->wrong_count + 1;
        } else {
            $card->correct_count = (int) $card->correct_count + 1;
        }

        if (! $correct || $isDue) {
            // Kartu naik kotak hanya saat jatuh tempo, jadi latihan acak tidak mempercepatnya.
            $card->box = $correct ? min((int) ($card->box ?? 1) + 1, count(UserVocabulary::INTERVALS)) : 1;
            $card->next_review_at = now()->addDays(UserVocabulary::INTERVALS[$card->box])->toImmutable();
        }

        $card->save();
        $this->activity->handle($user, ActivityType::VocabularyReviewed);

        return $card;
    }

    private function card(User $user, Vocabulary $vocabulary): UserVocabulary
    {
        return UserVocabulary::firstOrNew(['user_id' => $user->id, 'vocabulary_id' => $vocabulary->id]);
    }
}
