<?php

namespace App\Modules\Learning\Contracts;

use App\Models\User;

/**
 * Yang perlu diketahui Learning tentang latihan dan tes. Diisi oleh modul Assessment,
 * supaya Learning tidak bergantung pada modul itu.
 *
 * @phpstan-type ExerciseSummary array{id: string, title: string, type: string, question_count: int, is_locked: bool, best_percent: int|null}
 * @phpstan-type AssessmentSummary array{id: string, type: string, title: string, description: string|null, level: string|null, question_count: int, time_limit_seconds: int, passing_score: int, max_attempts: int|null, attempts_used: int, is_locked: bool, best_percent: int|null, is_passed: bool, has_open_attempt: bool}
 * @phpstan-type AssessmentResult array{id: string, title: string, type: string, score_percent: int, is_passed: bool|null, recommended_level: string|null, submitted_at: string}
 */
interface PracticeCatalog
{
    /** @return list<ExerciseSummary> */
    public function exercisesForLesson(?User $user, int $lessonId): array;

    /** @return ExerciseSummary|null */
    public function exercise(?User $user, int $exerciseId): ?array;

    /** Benar jika semua latihan terbit di lesson ini sudah mencapai nilai minimal. */
    public function lessonIsPassed(User $user, int $lessonId, int $minimumPercent): bool;

    /** @return list<AssessmentSummary> */
    public function assessmentsForCourse(User $user, int $courseId): array;

    /** @return array{exercises_completed: int, average_exercise_percent: int|null, assessments_passed: int, latest_assessment: AssessmentResult|null} */
    public function stats(User $user): array;

    /**
     * @param  list<int>  $exerciseIds
     * @param  list<int>  $assessmentIds
     * @return array{exercise: array<int, string>, assessment: array<int, string>}
     */
    public function titles(array $exerciseIds, array $assessmentIds): array;
}
