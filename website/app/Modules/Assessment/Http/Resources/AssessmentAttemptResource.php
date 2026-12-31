<?php

namespace App\Modules\Assessment\Http\Resources;

use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Models\AssessmentAttempt;
use App\Modules\Learning\Contracts\LearningGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AssessmentAttempt */
class AssessmentAttemptResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $isOpen = $this->status === AttemptStatus::InProgress;

        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'assessment' => [
                'id' => $this->assessment?->public_id,
                'title' => $this->assessment?->title,
                'type' => $this->assessment?->type->value,
                'passing_score' => $this->assessment?->passing_score,
            ],
            'deadline_at' => $this->deadline_at->toIso8601ZuluString(),
            // Hitungan mundur memakai angka ini, supaya jam perangkat yang salah tidak berpengaruh.
            'remaining_seconds' => $isOpen ? max(0, (int) now()->diffInSeconds($this->deadline_at)) : 0,
            'submitted_at' => $this->submitted_at?->toIso8601ZuluString(),
            'score_percent' => $isOpen ? null : $this->score_percent,
            'is_passed' => $isOpen ? null : $this->passed,
            'level_scores' => $isOpen ? null : $this->level_scores,
            'recommended_level' => app(LearningGateway::class)->levels()[$this->recommended_level_id ?? 0] ?? null,
            'questions' => QuestionPresenter::all(
                $this->question_snapshot,
                $this->answers->keyBy('assessment_question_id')->all(),
                ! $isOpen,
            ),
        ];
    }
}
