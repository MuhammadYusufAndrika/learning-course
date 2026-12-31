<?php

namespace App\Modules\Learning\Http\Resources;

use App\Models\User;
use App\Modules\Learning\Contracts\PracticeCatalog;
use App\Modules\Learning\Models\GrammarExample;
use App\Modules\Learning\Models\GrammarTopic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GrammarTopic */
class GrammarTopicResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'level' => $this->level?->code,
            'explanation' => $this->explanation,
            'formula' => $this->formula,
            'notes' => $this->notes,
            'examples' => $this->examples->map(fn (GrammarExample $example) => [
                'german' => $example->german,
                'translation_id' => $example->translation_id,
                'translation_en' => $example->translation_en,
                'note' => $example->note,
            ]),
            'exercise' => $this->exercise_id === null ? null
                : app(PracticeCatalog::class)->exercise($user, $this->exercise_id),
        ];
    }
}
