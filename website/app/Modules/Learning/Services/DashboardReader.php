<?php

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Contracts\PracticeCatalog;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\LearningActivity;
use App\Modules\Learning\Models\Lesson;
use Illuminate\Database\Eloquent\Collection;

class DashboardReader
{
    public function __construct(
        private readonly ProgressReader $progress,
        private readonly MaterialFinder $materials,
        private readonly LevelCatalog $levels,
        private readonly PracticeCatalog $practice,
    ) {}

    /** Lesson berikutnya di course yang terakhir dibuka dan belum selesai. */
    public function nextLesson(User $user): ?Lesson
    {
        foreach (CourseEnrollment::where('user_id', $user->id)->latest('updated_at')->limit(20)->pluck('course_id') as $courseId) {
            $remaining = $this->progress->remainingLessonIds($user, (int) $courseId);

            if ($remaining !== []) {
                return $this->materials->lessonsInOrder([$remaining[0]])->first();
            }
        }

        return null;
    }

    /** @return Collection<int, Lesson> lesson berikutnya di level pengguna, selain yang sedang dilanjutkan */
    public function recommended(User $user, ?Lesson $next, int $limit = 3): Collection
    {
        $level = $this->levels->currentCode($user) ?? array_values($this->levels->codes())[0] ?? null;
        $courseIds = $this->materials->courses($level)->pluck('courses.id')->all();

        if ($next !== null) {
            array_unshift($courseIds, $next->module()->value('course_id'));
        }

        $ids = [];

        foreach (array_unique($courseIds) as $courseId) {
            array_push($ids, ...$this->progress->remainingLessonIds($user, (int) $courseId));
        }

        return $this->materials->lessonsInOrder(array_slice(array_values(array_diff($ids, [$next?->id])), 0, $limit));
    }

    /** @return Collection<int, Course> */
    public function enrolledCourses(User $user): Collection
    {
        return $this->materials->courses()
            ->whereIn('courses.id', CourseEnrollment::where('user_id', $user->id)->select('course_id'))->get();
    }

    /** @return list<array{type: string, title: string|null, occurred_at: string}> */
    public function activities(User $user, int $limit): array
    {
        $rows = LearningActivity::where('user_id', $user->id)->where('type', '!=', ActivityType::StudyTime)
            ->latest('occurred_at')->latest('id')->limit($limit)->get();
        $ids = fn (string $type): array => array_values($rows->where('subject_type', $type)->pluck('subject_id')->all());

        $titles = [
            'lesson' => Lesson::withTrashed()->whereKey($ids('lesson'))->pluck('title', 'id')->all(),
            ...$this->practice->titles($ids('exercise'), $ids('assessment')),
        ];

        return array_values($rows->map(fn (LearningActivity $row) => [
            'type' => $row->type->value,
            'title' => $titles[$row->subject_type][$row->subject_id] ?? null,
            'occurred_at' => $row->occurred_at->toIso8601ZuluString(),
        ])->all());
    }
}
