<?php

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Jobs\GradeOpenAnswers;
use App\Modules\Assessment\Models\ExerciseAttempt;
use App\Modules\Assessment\Support\QuestionSnapshot;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Modules\Learning\Enums\ActivityType;
use Illuminate\Support\Facades\DB;

class SubmitExerciseAttempt
{
    public function __construct(private readonly LearningGateway $learning) {}

    /**
     * Penyerahan kedua untuk attempt yang sama mengembalikan hasil pertama.
     *
     * @param  array<array-key, mixed>  $answers  jawaban menurut id soal
     */
    public function handle(User $user, ExerciseAttempt $attempt, array $answers): ExerciseAttempt
    {
        $graded = DB::transaction(function () use ($attempt, $answers): bool {
            $locked = ExerciseAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== AttemptStatus::InProgress) {
                return false;
            }

            foreach ($locked->question_snapshot as $question) {
                $answer = QuestionSnapshot::cleanAnswer($question, $answers[$question['id']] ?? null);
                $grade = QuestionType::from($question['type'])->grader()->grade($question['key'], $answer);

                $locked->answers()->create([
                    'exercise_question_id' => $question['question_id'],
                    'answer' => $answer,
                    'is_correct' => $grade->isCorrect,
                    'score' => $grade->isCorrect === null ? null : round($grade->ratio * $question['weight'], 2),
                    'feedback' => $grade->notes,
                    'graded_by' => $grade->isCorrect === null ? null : 'auto',
                ]);
            }

            $locked->fill(['status' => AttemptStatus::Submitted, 'submitted_at' => now()]);
            self::updateScore($locked);

            return true;
        });

        $attempt->refresh()->unsetRelations();

        if ($graded) {
            $this->learning->recordActivity($user, ActivityType::ExerciseSubmitted, 'exercise', $attempt->exercise_id);
            $this->notifyLesson($user, $attempt);

            if ($attempt->answers()->whereNull('graded_by')->exists()) {
                GradeOpenAnswers::dispatch($attempt->id);
            }
        }

        return $attempt;
    }

    /** Soal yang menunggu penilaian belum dihitung ke nilai maksimum. */
    public static function updateScore(ExerciseAttempt $attempt): void
    {
        $weights = array_column($attempt->question_snapshot, 'weight', 'question_id');
        $graded = $attempt->answers()->whereNotNull('graded_by')->get();

        $attempt->score = (float) $graded->sum('score');
        $attempt->max_score = (float) $graded->sum(fn ($answer) => $weights[$answer->exercise_question_id] ?? 0);
        $attempt->save();
    }

    private function notifyLesson(User $user, ExerciseAttempt $attempt): void
    {
        if ($lessonId = $attempt->exercise?->lesson_id) {
            $this->learning->exerciseWasPassed($user, $lessonId);
        }
    }
}
