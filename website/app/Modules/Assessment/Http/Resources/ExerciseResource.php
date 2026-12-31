<?php

namespace App\Modules\Assessment\Http\Resources;

use App\Modules\Assessment\Models\Exercise;
use App\Modules\Learning\Contracts\LearningGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Exercise */
class ExerciseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'instruction' => $this->instruction,
            'type' => $this->type->value,
            'question_count' => $this->questions()->count(),
            'max_attempts' => $this->max_attempts,
            'lesson' => $this->lesson_id === null ? null : app(LearningGateway::class)->lessonReference($this->lesson_id),
        ];
    }
}
