<?php

namespace App\Modules\Learning\Http\Resources;

use App\Models\User;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Services\ProgressReader;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
class CourseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $progress = app(ProgressReader::class);
        /** @var User|null $user */
        $user = $request->user();

        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'description' => $this->description,
            'level' => $this->level?->code,
            'objectives' => $this->objectives ?? [],
            'estimated_minutes' => $this->estimated_minutes,
            'access_tier' => $this->access_tier->value,
            'thumbnail_url' => $this->thumbnail?->url(),
            'lesson_count' => count($progress->lessonIds($this->id)),
            'is_enrolled' => $user !== null && $progress->isEnrolled($user, $this->id),
            'progress' => $user === null ? null : $progress->course($user, $this->id),
            'modules' => ModuleResource::collection($this->whenLoaded('modules')),
        ];
    }
}
