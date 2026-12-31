<?php

namespace App\Modules\Learning\Http\Resources;

use App\Models\User;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Services\LessonAccess;
use App\Modules\Learning\Services\ProgressReader;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lesson */
class LessonSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'description' => $this->description,
            'kind' => $this->content_type->value,
            'estimated_minutes' => $this->estimated_minutes,
            'course_title' => $this->module?->course?->title,
            'is_locked' => app(LessonAccess::class)->isLocked($user, $this->resource),
            'is_completed' => $user !== null && app(ProgressReader::class)->isCompleted($user, $this->id),
        ];
    }
}
