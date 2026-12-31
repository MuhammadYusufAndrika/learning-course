<?php

namespace App\Modules\Learning\Http\Resources;

use App\Models\User;
use App\Modules\Learning\Contracts\PracticeCatalog;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonContent;
use App\Modules\Learning\Services\ProgressReader;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lesson */
class LessonResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $course = $this->module?->course;
        /** @var User|null $user */
        $user = $request->user();

        return [
            'id' => $this->public_id,
            'title' => $this->title,
            'description' => $this->description,
            'kind' => $this->content_type->value,
            'objectives' => $this->objectives ?? [],
            'estimated_minutes' => $this->estimated_minutes,
            'course' => ['id' => $course?->public_id, 'title' => $course?->title],
            'module' => ['id' => $this->module?->public_id, 'title' => $this->module?->title],
            'completion' => [
                'type' => $this->completionType()->value,
                'minimum_percent' => $this->minimumPercent(),
            ],
            'is_completed' => $user !== null && app(ProgressReader::class)->isCompleted($user, $this->id),
            'contents' => $this->contents->map(fn (LessonContent $content) => new LessonContentResource($content, $this->resource)),
            'exercises' => app(PracticeCatalog::class)->exercisesForLesson($user, $this->id),
            'previous_lesson_id' => $this->neighbour(-1),
            'next_lesson_id' => $this->neighbour(1),
        ];
    }

    private function neighbour(int $offset): ?string
    {
        $ids = app(ProgressReader::class)->lessonIds((int) $this->module?->course_id);
        $position = array_search($this->id, $ids, true);
        $id = $position === false ? null : ($ids[$position + $offset] ?? null);

        return $id === null ? null : Lesson::whereKey($id)->value('public_id');
    }
}
