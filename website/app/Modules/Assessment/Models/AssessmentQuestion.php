<?php

namespace App\Modules\Assessment\Models;

use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Support\Question;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property QuestionType $type
 * @property list<array{id: string, label: string, is_correct: bool, match_key: string|null}> $options
 * @property array<string, mixed> $answer_key
 */
#[Unguarded]
class AssessmentQuestion extends Model implements Question
{
    use HasPublicId, SoftDeletes;

    public function optionList(): array
    {
        return $this->options;
    }

    public function levelId(): ?int
    {
        return $this->cefr_level_id;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => QuestionType::class, 'options' => 'array', 'answer_key' => 'array'];
    }
}
