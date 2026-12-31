<?php

namespace App\Modules\Assessment\Actions;

use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Models\AssessmentAttempt;
use App\Modules\Assessment\Support\QuestionSnapshot;
use App\Support\Api\ApiException;
use Illuminate\Support\Facades\DB;

class SaveAssessmentAnswers
{
    public function __construct(private readonly FinishAssessmentAttempt $finish) {}

    /**
     * Menyimpan jawaban sementara, supaya tidak hilang jika waktu habis atau koneksi putus.
     *
     * @param  array<array-key, mixed>  $answers
     */
    public function handle(AssessmentAttempt $attempt, array $answers): void
    {
        if ($attempt->status === AttemptStatus::InProgress && $attempt->isPastDeadline()) {
            $this->finish->handle($attempt);
        }

        DB::transaction(function () use ($attempt, $answers): void {
            $locked = AssessmentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== AttemptStatus::InProgress) {
                throw new ApiException('attempt_closed', 409, __('This test is already closed.'));
            }

            self::store($locked, $answers);
        });
    }

    /** @param  array<array-key, mixed>  $answers */
    public static function store(AssessmentAttempt $attempt, array $answers): void
    {
        foreach ($attempt->question_snapshot as $question) {
            if (array_key_exists($question['id'], $answers)) {
                $attempt->answers()->updateOrCreate(
                    ['assessment_question_id' => $question['question_id']],
                    ['answer' => QuestionSnapshot::cleanAnswer($question, $answers[$question['id']])],
                );
            }
        }
    }
}
