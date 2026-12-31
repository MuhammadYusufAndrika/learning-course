<?php

namespace App\Modules\Learning\Actions;

use App\Models\User;
use App\Modules\Learning\Contracts\PracticeCatalog;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Enums\CompletionType;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\UserVocabulary;
use App\Modules\Learning\Services\LessonAccess;
use App\Modules\Learning\Services\ProgressReader;
use App\Support\Api\ApiException;
use Illuminate\Support\Facades\DB;

class CompleteLesson
{
    public function __construct(
        private readonly LessonAccess $access,
        private readonly PracticeCatalog $practice,
        private readonly EnrollInCourse $enroll,
        private readonly RecordActivity $activity,
        private readonly ProgressReader $progress,
    ) {}

    /** Aman diulang: tanggal selesai pertama tidak berubah. */
    public function handle(User $user, Lesson $lesson): LessonProgress
    {
        $this->access->ensureOpen($user, $lesson);

        if ($lesson->completionType() === CompletionType::ExercisePassed
            && ! $this->practice->lessonIsPassed($user, $lesson->id, $lesson->minimumPercent())) {
            throw new ApiException('exercise_not_passed', 409, __('Finish the exercises with at least :percent% first.', [
                'percent' => $lesson->minimumPercent(),
            ]));
        }

        return DB::transaction(function () use ($user, $lesson): LessonProgress {
            $progress = LessonProgress::firstOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id]);

            $progress->status = 'completed';
            $progress->first_completed_at ??= now()->toImmutable();
            $progress->last_viewed_at = now()->toImmutable();
            $progress->times_completed = (int) $progress->times_completed + 1;
            $progress->save();

            $this->activity->handle($user, ActivityType::LessonCompleted, 'lesson', $lesson->id);
            $this->addToReviewDeck($user, $lesson);

            $course = $lesson->module()->firstOrFail()->course()->firstOrFail();
            $enrollment = $this->enroll->handle($user, $course);

            if ($enrollment->completed_at === null && $this->progress->remainingLessonIds($user, $course->id) === []) {
                $enrollment->update(['status' => 'completed', 'completed_at' => now()]);
            }

            return $progress;
        });
    }

    /** Kosakata lesson yang selesai masuk ke kartu review mulai besok. */
    private function addToReviewDeck(User $user, Lesson $lesson): void
    {
        UserVocabulary::insertOrIgnore($lesson->vocabularies()->pluck('vocabularies.id')->map(fn ($id) => [
            'user_id' => $user->id,
            'vocabulary_id' => $id,
            'box' => 1,
            'next_review_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ])->all());
    }
}
