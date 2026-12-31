<?php

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Assessment\Models\ExerciseAttempt;
use App\Modules\Assessment\Models\ExerciseQuestion;
use App\Modules\Assessment\Services\PracticeAccess;
use App\Modules\Assessment\Support\QuestionSnapshot;
use App\Support\Api\ApiException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;

class StartExerciseAttempt
{
    public function __construct(private readonly PracticeAccess $access) {}

    /** Attempt yang belum diserahkan dilanjutkan, bukan dibuat ulang. */
    public function handle(User $user, Exercise $exercise): ExerciseAttempt
    {
        $this->access->ensureExerciseOpen($user, $exercise);

        if ($open = $this->openAttempt($user, $exercise)) {
            return $open;
        }

        $this->access->ensureAttemptsLeft($user, $exercise);

        $questions = array_values($exercise->questions()->with('options')->get()
            ->map(fn (ExerciseQuestion $question) => QuestionSnapshot::of($question, $exercise->shuffle_questions))->all());

        if ($questions === []) {
            throw new ApiException('not_ready', 409, __('This exercise has no questions yet.'));
        }

        try {
            return $exercise->attempts()->create([
                'user_id' => $user->id,
                'attempt_no' => 1 + (int) $exercise->attempts()->where('user_id', $user->id)->max('attempt_no'),
                'question_snapshot' => $exercise->shuffle_questions ? Arr::shuffle($questions) : $questions,
                'status' => AttemptStatus::InProgress,
                'started_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            // Permintaan lain yang bersamaan sudah membuatnya.
            return $this->openAttempt($user, $exercise) ?? throw $e;
        }
    }

    private function openAttempt(User $user, Exercise $exercise): ?ExerciseAttempt
    {
        return $exercise->attempts()->where('user_id', $user->id)->where('status', AttemptStatus::InProgress)->first();
    }
}
