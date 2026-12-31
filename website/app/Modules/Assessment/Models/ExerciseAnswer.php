<?php

namespace App\Modules\Assessment\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed>|null $answer
 * @property bool|null $is_correct
 * @property list<string>|null $feedback
 */
#[Unguarded]
class ExerciseAnswer extends Model
{
    /** @return BelongsTo<ExerciseAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExerciseAttempt::class, 'exercise_attempt_id');
    }

    /** @return BelongsTo<ExerciseQuestion, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(ExerciseQuestion::class, 'exercise_question_id')->withTrashed();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['answer' => 'array', 'is_correct' => 'boolean', 'feedback' => 'array'];
    }
}
