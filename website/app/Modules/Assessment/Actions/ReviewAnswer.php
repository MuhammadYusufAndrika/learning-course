<?php

namespace App\Modules\Assessment\Actions;

use App\Modules\Assessment\Models\ExerciseAnswer;
use App\Modules\Assessment\Models\ExerciseAttempt;
use App\Modules\Learning\Contracts\LearningGateway;
use Illuminate\Support\Facades\DB;

/** Penilaian admin atau AI untuk jawaban terbuka yang tidak ada di daftar jawaban. */
class ReviewAnswer
{
    public function __construct(private readonly LearningGateway $learning) {}

    /**
     * @param  list<string>  $feedback
     * @return bool false jika jawaban sudah dinilai lebih dulu
     */
    public function handle(ExerciseAnswer $answer, bool $isCorrect, string $gradedBy = 'admin', array $feedback = []): bool
    {
        $attempt = DB::transaction(function () use ($answer, $isCorrect, $gradedBy, $feedback): ?ExerciseAttempt {
            $attempt = ExerciseAttempt::whereKey($answer->exercise_attempt_id)->lockForUpdate()->firstOrFail();
            $locked = ExerciseAnswer::whereKey($answer->id)->lockForUpdate()->firstOrFail();

            if ($locked->graded_by !== null) {
                return null;
            }

            $weight = array_column($attempt->question_snapshot, 'weight', 'question_id')[$locked->exercise_question_id] ?? 0;
            $locked->update([
                'is_correct' => $isCorrect,
                'score' => $isCorrect ? $weight : 0,
                'feedback' => $feedback,
                'graded_by' => $gradedBy,
            ]);
            SubmitExerciseAttempt::updateScore($attempt);

            return $attempt;
        });

        if ($attempt === null) {
            return false;
        }

        if (($lessonId = $attempt->exercise?->lesson_id) && $attempt->user !== null) {
            $this->learning->exerciseWasPassed($attempt->user, $lessonId);
        }

        return true;
    }
}
