<?php

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\LearningActivity;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use Carbon\CarbonImmutable;

/** Progress selalu dihitung dari lesson yang sedang terbit, jadi tetap benar setelah admin mengubah materi. */
class ProgressReader
{
    public const int DEFAULT_GOAL_MINUTES = 15;

    /** @var array<int, list<int>>|null id lesson terbit menurut course, sesuai urutan belajar */
    private ?array $lessonsByCourse = null;

    /** @var array<int, array<int, true>> */
    private array $completed = [];

    /** @var array<int, array<int, true>> */
    private array $enrolled = [];

    public function isCompleted(User $user, int $lessonId): bool
    {
        return isset($this->completedLessons($user)[$lessonId]);
    }

    public function isEnrolled(User $user, int $courseId): bool
    {
        $this->enrolled[$user->id] ??= array_fill_keys(
            CourseEnrollment::where('user_id', $user->id)->pluck('course_id')->all(),
            true,
        );

        return isset($this->enrolled[$user->id][$courseId]);
    }

    /** @return array{completed: int, total: int, percent: int} */
    public function course(User $user, int $courseId): array
    {
        $lessons = $this->lessonIds($courseId);
        $completed = count(array_intersect_key($this->completedLessons($user), array_flip($lessons)));

        return [
            'completed' => $completed,
            'total' => count($lessons),
            'percent' => $lessons === [] ? 0 : intdiv($completed * 100, count($lessons)),
        ];
    }

    /** @return list<int> */
    public function lessonIds(int $courseId): array
    {
        if ($this->lessonsByCourse === null) {
            $this->lessonsByCourse = [];

            $rows = Lesson::query()->visible()
                ->join('modules', 'modules.id', '=', 'lessons.module_id')
                ->orderBy('modules.sort_order')->orderBy('modules.id')
                ->orderBy('lessons.sort_order')->orderBy('lessons.id')
                ->toBase()->get(['lessons.id', 'modules.course_id']);

            foreach ($rows as $row) {
                $this->lessonsByCourse[(int) $row->course_id][] = (int) $row->id;
            }
        }

        return $this->lessonsByCourse[$courseId] ?? [];
    }

    /** @return list<int> lesson terbit yang belum selesai, sesuai urutan belajar */
    public function remainingLessonIds(User $user, int $courseId): array
    {
        return array_values(array_filter(
            $this->lessonIds($courseId),
            fn (int $id) => ! $this->isCompleted($user, $id),
        ));
    }

    /** Hari beruntun menurut `local_date`. Hari ini boleh belum terisi. */
    public function streak(User $user): int
    {
        $days = LearningActivity::where('user_id', $user->id)
            ->whereIn('type', ActivityType::qualifying())
            ->toBase()->distinct()->orderByDesc('local_date')->limit(1000)->pluck('local_date')->all();

        // Hari terakhir bisa tampak "besok" jika siswa pindah ke zona waktu yang lebih barat.
        if (($days[0] ?? '') < CarbonImmutable::now($user->timezone)->subDay()->toDateString()) {
            return 0;
        }

        $day = CarbonImmutable::parse($days[0]);
        $streak = 0;

        while (($days[$streak] ?? null) === $day->toDateString()) {
            $streak++;
            $day = $day->subDay();
        }

        return $streak;
    }

    /** @return array{lessons_completed: int, seconds_total: int, seconds_today: int, daily_goal_minutes: int, streak_days: int, current_level: string|null} */
    public function summary(User $user): array
    {
        $studied = fn () => LearningActivity::where('user_id', $user->id);

        return [
            'lessons_completed' => count($this->completedLessons($user)),
            'seconds_total' => (int) $studied()->sum('seconds'),
            'seconds_today' => (int) $studied()->where('local_date', CarbonImmutable::now($user->timezone)->toDateString())->sum('seconds'),
            'daily_goal_minutes' => (int) ($user->profile->daily_goal_minutes ?? self::DEFAULT_GOAL_MINUTES),
            'streak_days' => $this->streak($user),
            'current_level' => app(LevelCatalog::class)->currentCode($user),
        ];
    }

    /** Dipanggil setelah progress berubah di permintaan yang sama. */
    public function forget(User $user): void
    {
        unset($this->completed[$user->id], $this->enrolled[$user->id]);
    }

    /** @return array<int, true> */
    private function completedLessons(User $user): array
    {
        return $this->completed[$user->id] ??= array_fill_keys(
            LessonProgress::where('user_id', $user->id)->whereNotNull('first_completed_at')->pluck('lesson_id')->all(),
            true,
        );
    }
}
