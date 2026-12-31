<?php

namespace App\Modules\Learning\Http\Resources;

use App\Modules\Learning\Models\UserVocabulary;
use App\Modules\Learning\Models\Vocabulary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Vocabulary */
class VocabularyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var UserVocabulary|null $state */
        $state = $this->relationLoaded('userStates') ? $this->userStates->first() : null;

        return [
            'id' => $this->public_id,
            'german' => $this->german,
            'article' => $this->article,
            'plural' => $this->plural,
            'part_of_speech' => $this->part_of_speech->value,
            'translation_id' => $this->translation_id,
            'translation_en' => $this->translation_en,
            'example_de' => $this->example_de,
            'example_id' => $this->example_id,
            'audio_url' => $this->audio?->url(),
            'level' => $this->level?->code,
            'category' => $this->category?->name,
            'is_saved' => $state?->saved_at !== null,
            'is_favorite' => $state !== null && $state->is_favorite,
            'box' => $state?->next_review_at === null ? null : $state->box,
            'next_review_at' => $state?->next_review_at?->toIso8601ZuluString(),
        ];
    }
}
