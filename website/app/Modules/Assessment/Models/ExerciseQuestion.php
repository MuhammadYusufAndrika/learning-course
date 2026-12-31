<?php

namespace App\Modules\Assessment\Models;

use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Support\Question;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property QuestionType $type
 * @property array<string, mixed> $answer_key
 */
#[Unguarded]
class ExerciseQuestion extends Model implements Question
{
    use HasPublicId, SoftDeletes;

    /** @return HasMany<ExerciseOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(ExerciseOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function optionList(): array
    {
        return array_values($this->options->map(fn (ExerciseOption $option) => [
            'id' => $option->public_id,
            'label' => $option->label,
            'is_correct' => $option->is_correct,
            'match_key' => $option->match_key,
        ])->all());
    }

    public function levelId(): ?int
    {
        return null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => QuestionType::class, 'answer_key' => 'array'];
    }
}
