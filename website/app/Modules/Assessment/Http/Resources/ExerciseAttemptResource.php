<?php

namespace App\Modules\Assessment\Http\Resources;

use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Models\ExerciseAttempt;
use App\Modules\Learning\Contracts\LearningGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExerciseAttempt */
class ExerciseAttemptResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $exercise = $this->exercise;
        $answers = $this->answers->keyBy('exercise_question_id');

        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'attempt_no' => $this->attempt_no,
            'exercise' => [
                'id' => $exercise?->public_id,
                'title' => $exercise?->title,
                'instruction' => $exercise?->instruction,
            ],
            'lesson' => $exercise?->lesson_id === null ? null
                : app(LearningGateway::class)->lessonReference($exercise->lesson_id),
            'started_at' => $this->started_at->toIso8601ZuluString(),
            'submitted_at' => $this->submitted_at?->toIso8601ZuluString(),
            'score_percent' => $this->percent(),
            'pending_count' => $this->status === AttemptStatus::Submitted ? $answers->whereNull('graded_by')->count() : 0,
            'questions' => QuestionPresenter::all($this->question_snapshot, $answers->all(), $this->status === AttemptStatus::Submitted),
        ];
    }
}
