<?php

namespace App\Modules\Assessment\Services;

use App\Models\User;
use App\Modules\Assessment\Enums\AssessmentType;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentAttempt;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Assessment\Models\ExerciseAttempt;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Modules\Learning\Contracts\PracticeCatalog;
use App\Modules\Learning\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * @phpstan-import-type ExerciseSummary from PracticeCatalog
 * @phpstan-import-type AssessmentSummary from PracticeCatalog
 * @phpstan-import-type AssessmentResult from PracticeCatalog
 */
class PracticeCatalogService implements PracticeCatalog
{
    public function __construct(
        private readonly PracticeAccess $access,
        private readonly LearningGateway $learning,
    ) {}

    public function exercisesForLesson(?User $user, int $lessonId): array
    {
        return array_values($this->published($lessonId)->get()
            ->map(fn (Exercise $exercise) => $this->summary($user, $exercise))->all());
    }

    public function exercise(?User $user, int $exerciseId): ?array
    {
        $exercise = Exercise::query()->where('status', PublishStatus::Published)->withCount('questions')->find($exerciseId);

        return $exercise === null ? null : $this->summary($user, $exercise);
    }

    public function lessonIsPassed(User $user, int $lessonId, int $minimumPercent): bool
    {
        return $this->published($lessonId)->get()->every(
            fn (Exercise $exercise) => $exercise->attempts()
                ->where('user_id', $user->id)->where('status', AttemptStatus::Submitted)
                // Jawaban yang masih menunggu penilaian tidak menahan siswa.
                ->whereRaw('score * 100 >= ? * max_score', [$minimumPercent])->exists(),
        );
    }

    public function assessmentsForCourse(User $user, int $courseId): array
    {
        return $this->assessments($user, fn (Builder $query) => $query->where('course_id', $courseId));
    }

    /**
     * @param  callable(Builder<Assessment>): mixed  $filter
     * @return list<AssessmentSummary>
     */
    public function assessments(User $user, callable $filter): array
    {
        $query = Assessment::query()->where('status', PublishStatus::Published)->orderBy('cefr_level_id')->orderBy('id');
        $filter($query);

        return array_values($query->get()
            ->filter(fn (Assessment $assessment) => ($assessment->course_id === null || $this->learning->courseIsVisible($assessment->course_id))
                && ($assessment->module_id === null || $this->learning->moduleIsVisible($assessment->module_id)))
            ->map(fn (Assessment $assessment) => $this->assessmentSummary($user, $assessment))->all());
    }

    /** @return AssessmentSummary */
    public function assessmentSummary(User $user, Assessment $assessment): array
    {
        $attempts = $assessment->attempts()->where('user_id', $user->id)->get(['id', 'status', 'deadline_at', 'score_percent', 'passed']);

        return [
            'id' => $assessment->public_id,
            'type' => $assessment->type->value,
            'title' => $assessment->title,
            'description' => $assessment->description,
            'level' => $this->learning->levels()[$assessment->cefr_level_id ?? 0] ?? null,
            'question_count' => (int) $assessment->questions_per_attempt,
            'time_limit_seconds' => (int) $assessment->time_limit_seconds,
            'passing_score' => (int) $assessment->passing_score,
            'max_attempts' => $assessment->max_attempts,
            'attempts_used' => $attempts->count(),
            'is_locked' => $this->access->assessmentIsLocked($user, $assessment),
            'best_percent' => $attempts->max('score_percent'),
            'is_passed' => $attempts->contains('passed', true),
            'has_open_attempt' => $attempts->contains(fn (AssessmentAttempt $attempt) => $attempt->status === AttemptStatus::InProgress && ! $attempt->isPastDeadline()),
        ];
    }

    public function stats(User $user): array
    {
        $exercises = ExerciseAttempt::where('user_id', $user->id)->where('status', AttemptStatus::Submitted);
        $average = (clone $exercises)->where('max_score', '>', 0)->selectRaw('avg(score / max_score) * 100 as average')->value('average');
        $latest = AssessmentAttempt::where('user_id', $user->id)->whereNotNull('submitted_at')
            ->with('assessment')->latest('submitted_at')->latest('id')->first();

        return [
            'exercises_completed' => (clone $exercises)->distinct()->count('exercise_id'),
            'average_exercise_percent' => $average === null ? null : (int) round((float) $average),
            'assessments_passed' => AssessmentAttempt::where('user_id', $user->id)->where('passed', true)->distinct()->count('assessment_id'),
            'latest_assessment' => $latest === null ? null : $this->result($latest),
        ];
    }

    /** @return AssessmentResult */
    public function result(AssessmentAttempt $attempt): array
    {
        return [
            'id' => $attempt->public_id,
            'title' => (string) $attempt->assessment?->title,
            'type' => (string) $attempt->assessment?->type->value,
            'score_percent' => (int) $attempt->score_percent,
            'is_passed' => $attempt->assessment?->type === AssessmentType::Placement ? null : $attempt->passed,
            'recommended_level' => $this->learning->levels()[$attempt->recommended_level_id ?? 0] ?? null,
            'submitted_at' => (string) $attempt->submitted_at?->toIso8601ZuluString(),
        ];
    }

    public function titles(array $exerciseIds, array $assessmentIds): array
    {
        return [
            'exercise' => Exercise::withTrashed()->whereKey($exerciseIds)->pluck('title', 'id')->all(),
            'assessment' => Assessment::withTrashed()->whereKey($assessmentIds)->pluck('title', 'id')->all(),
        ];
    }

    /** @return Builder<Exercise> */
    private function published(int $lessonId): Builder
    {
        return Exercise::query()->where('lesson_id', $lessonId)->where('status', PublishStatus::Published)
            ->withCount('questions')->orderBy('sort_order')->orderBy('id');
    }

    /** @return ExerciseSummary */
    private function summary(?User $user, Exercise $exercise): array
    {
        $best = $user === null ? null : $exercise->attempts()
            ->where('user_id', $user->id)->where('status', AttemptStatus::Submitted)->where('max_score', '>', 0)
            ->selectRaw('max(score / max_score) * 100 as best')->value('best');

        return [
            'id' => $exercise->public_id,
            'title' => $exercise->title,
            'type' => $exercise->type->value,
            'question_count' => (int) $exercise->getAttribute('questions_count'),
            'is_locked' => $this->access->exerciseIsLocked($user, $exercise),
            'best_percent' => $best === null ? null : (int) round((float) $best),
        ];
    }
}
