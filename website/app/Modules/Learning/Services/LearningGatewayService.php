<?php

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Actions\CompleteLesson;
use App\Modules\Learning\Actions\RecordActivity;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Enums\CompletionType;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\Module;
use App\Support\Api\ApiException;

class LearningGatewayService implements LearningGateway
{
    public function __construct(
        private readonly LessonAccess $access,
        private readonly LevelCatalog $levels,
        private readonly RecordActivity $activity,
    ) {}

    public function ensureLessonOpen(User $user, int $lessonId): void
    {
        $this->access->ensureOpen($user, Lesson::query()->visible()->whereKey($lessonId)->firstOrFail());
    }

    public function courseIsVisible(int $courseId): bool
    {
        return Course::query()->visible()->whereKey($courseId)->exists();
    }

    public function moduleIsVisible(int $moduleId): bool
    {
        return Module::query()->visible()->whereKey($moduleId)->exists();
    }

    public function lessonReference(int $lessonId): ?array
    {
        $lesson = Lesson::find($lessonId);

        return $lesson === null ? null : ['id' => $lesson->public_id, 'title' => $lesson->title];
    }

    public function levels(): array
    {
        return $this->levels->codes();
    }

    public function currentLevel(User $user): ?string
    {
        return $this->levels->currentCode($user);
    }

    public function recordActivity(User $user, ActivityType $type, string $subjectType, int $subjectId, int $seconds = 0): void
    {
        $this->activity->handle($user, $type, $subjectType, $subjectId, $seconds);
    }

    public function exerciseWasPassed(User $user, int $lessonId): void
    {
        $lesson = Lesson::query()->visible()->find($lessonId);

        if ($lesson?->completionType() !== CompletionType::ExercisePassed) {
            return;
        }

        try {
            app(CompleteLesson::class)->handle($user, $lesson);
        } catch (ApiException) {
            // Masih ada latihan lain di lesson ini yang belum lulus.
        }
    }
}
