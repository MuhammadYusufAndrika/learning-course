<?php

namespace App\Modules\Assessment\Http\Resources;

use App\Modules\Assessment\Models\ExerciseAttempt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExerciseAttempt */
class ExerciseAttemptSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'attempt_no' => $this->attempt_no,
            'score_percent' => $this->percent(),
            'submitted_at' => $this->submitted_at?->toIso8601ZuluString(),
        ];
    }
}
